<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Post;
use App\Models\Prospect;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use App\Services\PaymentService;
use App\Support\Validasi;

class CatalogController extends Controller
{
    public function index(Request $r)
    {
        $q = Vehicle::query()->where('status', 'tersedia');
        if ($r->filled('q')) {
            $s = $r->input('q');
            $q->where(fn ($x) => $x->where('brand', 'like', "%{$s}%")->orWhere('model', 'like', "%{$s}%"));
        }
        if ($r->filled('body')) $q->where('body_type', $r->input('body'));
        if ($r->filled('brand')) $q->where('brand', $r->input('brand'));
        if ($r->filled('maks')) $q->where('price', '<=', (int) $r->input('maks'));

        return view('katalog.index', [
            'vehicles' => $q->orderByDesc('featured')->latest()->limit(60)->get(),
            'brands' => Vehicle::distinct()->orderBy('brand')->pluck('brand'),
            'bodies' => Vehicle::distinct()->orderBy('body_type')->pluck('body_type'),
            'stats' => ['unit' => Vehicle::where('status', 'tersedia')->count(), 'merek' => Vehicle::distinct()->count('brand'), 'cabang' => Branch::count()],
            'berita' => Post::where('is_published', true)->where('type', 'berita')->latest()->take(3)->get(),
            'promos' => Post::where('is_published', true)->whereIn('type', ['promo', 'banner'])->latest()->take(3)->get(),
        ]);
    }

    public function show(Vehicle $vehicle)
    {
        return view('katalog.show', [
            'v' => $vehicle,
            'fee' => min((int) config('midtrans.booking_fee'), (int) $vehicle->price),
            'similar' => Vehicle::where('body_type', $vehicle->body_type)->where('id', '!=', $vehicle->id)->where('status', 'tersedia')->limit(3)->get(),
        ]);
    }

    /** Minat beli (tunai/kredit) -> prospek CRM; opsional langsung bayar tanda jadi lewat Midtrans. */
    public function interest(Request $r, Vehicle $vehicle)
    {
        abort_if($vehicle->status !== 'tersedia', 404);
        $r->merge(['phone' => Validasi::cleanPhone($r->input('phone'))]);
        $tunai = $r->input('metode') === 'tunai';
        $d = $r->validate([
            'website' => 'prohibited', // kolom jebakan untuk bot; harus kosong
            'metode' => 'required|in:tunai,kredit',
            'name' => ['required', 'string', 'max:100', 'regex:/^[\pL\s\.\'\-]+$/u'],
            'phone' => ['required', 'regex:' . Validasi::PHONE],
            'email' => 'nullable|email:rfc|max:150',
            'down_payment' => $tunai ? 'nullable' : 'required|integer|min:0|max:' . $vehicle->price,
            'tenor' => $tunai ? 'nullable' : 'required|in:' . implode(',', config('mejeng.tenors')),
        ], ['phone.regex' => Validasi::PHONE_MSG, 'name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.', 'website.prohibited' => 'Permintaan tidak dapat diproses.']);
        unset($d['website']);
        if ($tunai) { $d['down_payment'] = $vehicle->price; $d['tenor'] = 0; }
        $bayar = $r->boolean('bayar');

        // Cegah duplikat: nomor yang sama untuk unit yang sama dalam 24 jam terakhir
        $existing = Prospect::where('vehicle_id', $vehicle->id)->where('phone', $d['phone'])->where('created_at', '>=', now()->subDay())->latest('id')->first();
        if ($existing && ! $bayar) {
            return back()->with('ok', 'Permintaan Anda untuk unit ini sudah kami terima. Tim kami akan segera menghubungi Anda.');
        }
        $cicilan = $tunai ? 0 : Prospect::hitung($vehicle->price, $d['down_payment'], $d['tenor']);

        $prospect = $existing ?: Prospect::create($d + ['vehicle_id' => $vehicle->id, 'user_id' => $r->user()?->id, 'installment' => $cicilan]);

        // Pemberitahuan ke WhatsApp admin (opsional: isi WA_ADMIN_NUMBER di .env)
        if (! $existing && config('mejeng.wa_admin_number')) {
            \App\Services\WhatsAppService::send(config('mejeng.wa_admin_number'),
                "Prospek baru Mejeng Auto\nNama: {$prospect->name}\nWA: {$prospect->phone}\nUnit: {$vehicle->title}\nMetode: " . ($tunai ? 'Tunai' : 'Kredit')
                . ($tunai ? '' : "\nDP: Rp " . number_format($prospect->down_payment, 0, ',', '.') . "\nCicilan: Rp " . number_format($cicilan, 0, ',', '.') . "/bln ({$prospect->tenor} bln)")
                . "\nBuka: " . route('sim.crm.prospek', $prospect), [], true);
        }

        if ($bayar) {
            return redirect()->route('bayar', \App\Services\PaymentService::bookingFee($prospect)->public_token);
        }
        return back()->with('ok', $tunai
            ? 'Terima kasih! Tim sales akan menghubungi Anda untuk pembelian tunai.'
            : 'Terima kasih! Tim sales akan menghubungi Anda. Estimasi cicilan Rp ' . number_format($cicilan, 0, ',', '.') . '/bulan.');
    }
}
