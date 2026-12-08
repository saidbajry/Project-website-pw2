<?php

namespace App\Http\Controllers;

use App\Models\CrmInteraction;
use App\Models\GarageVehicle;
use App\Models\MessageTemplate;
use App\Models\Part;
use App\Models\Post;
use App\Models\Prospect;
use App\Models\PurchaseOrder;
use App\Models\ServiceBooking;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Services\ImageService;
use App\Services\MessageBuilder;
use App\Services\PaymentService;
use App\Services\WhatsAppService;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Support\Validasi;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    // ---------- Dashboard operasional ----------
    public function dashboard()
    {
        return view('sim.dashboard', [
            'bookingHariIni' => ServiceBooking::whereDate('booking_date', today())->where('status', '!=', 'batal')->count(),
            'bookingBaru' => ServiceBooking::whereDate('created_at', today())->count(),
            'bookingMenunggu' => ServiceBooking::where('status', 'menunggu')->count(),
            'woAktif' => WorkOrder::whereIn('status', ['antri', 'dikerjakan'])->count(),
            'prospekBaru' => Prospect::where('status', 'baru')->count(),
            'stokMenipis' => Part::whereColumn('stock', '<=', 'min_stock')->get(),
            'bookings' => ServiceBooking::with(['vehicle', 'branch', 'user'])->where('status', 'menunggu')->orderBy('booking_date')->take(6)->get(),
            'orders' => WorkOrder::with(['vehicle', 'mechanic'])->whereIn('status', ['antri', 'dikerjakan'])->latest()->take(6)->get(),
            'prospects' => Prospect::with('vehicle')->where('status', 'baru')->latest()->take(5)->get(),
        ]);
    }

    // ---------- CRM ----------
    public function crm(Request $r)
    {
        $q = Prospect::with('vehicle')->latest();
        if ($r->filled('status')) $q->where('status', $r->input('status'));
        return view('sim.crm', ['prospects' => $q->limit(100)->get(), 'counts' => Prospect::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')]);
    }

    public function crmUpdate(Request $r, Prospect $prospect)
    {
        $d = $r->validate(['status' => 'required|in:' . implode(',', Prospect::STATUSES), 'notes' => 'nullable|string|max:500']);
        $old = $prospect->status;
        $prospect->update($d);
        if ($old !== $d['status']) {
            CrmInteraction::create(['prospect_id' => $prospect->id, 'staff_id' => auth()->id(), 'type' => 'catatan', 'note' => "Status diubah: {$old} → {$d['status']}" . (! empty($d['notes']) ? " ({$d['notes']})" : '')]);
        }
        if ($d['status'] === 'deal') $prospect->vehicle?->update(['status' => 'terjual']);
        return back()->with('ok', 'Prospek diperbarui.');
    }

    // ---------- Manajemen bengkel & work order ----------
    public function workshop()
    {
        return view('sim.bengkel', [
            'bookings' => ServiceBooking::with(['vehicle', 'branch', 'user', 'workOrder'])->whereIn('status', ['menunggu', 'dikonfirmasi'])->orderBy('booking_date')->orderBy('booking_time')->get(),
            'orders' => WorkOrder::with(['vehicle', 'mechanic'])->latest()->limit(40)->get(),
            'board' => [
                'antri' => WorkOrder::with(['vehicle', 'mechanic'])->where('status', 'antri')->orderBy('queue_no')->orderBy('id')->get(),
                'dikerjakan' => WorkOrder::with(['vehicle', 'mechanic'])->where('status', 'dikerjakan')->orderBy('started_at')->get(),
                'selesai' => WorkOrder::with(['vehicle', 'mechanic'])->whereIn('status', ['selesai', 'diambil'])->whereDate('finished_at', today())->latest('finished_at')->get(),
            ],
        ]);
    }

    public function bookingConfirm(ServiceBooking $booking)
    {
        abort_unless($booking->status === 'menunggu', 422, 'Hanya booking berstatus menunggu yang bisa dikonfirmasi.');
        $booking->update(['status' => 'dikonfirmasi']);
        return back()->with('ok', 'Booking dikonfirmasi.');
    }

    public function woCreate(ServiceBooking $booking)
    {
        abort_if($booking->status === 'batal', 422, 'Booking ini sudah dibatalkan pelanggan.');
        if ($booking->workOrder) return redirect()->route('sim.wo.show', $booking->workOrder);

        $no = WorkOrder::whereDate('created_at', today())->count() + 1;
        $kode = 'WO-' . now()->format('ymd') . '-' . str_pad($no, 3, '0', STR_PAD_LEFT);
        $wo = WorkOrder::create([
            'code' => $kode,
            'queue_no' => $no,
            'service_booking_id' => $booking->id,
            'garage_vehicle_id' => $booking->garage_vehicle_id,
            'km_in' => $booking->vehicle->current_km,
            'notes' => $booking->complaint,
        ]);
        $booking->update(['status' => 'dikonfirmasi']);
        return redirect()->route('sim.wo.show', $wo)->with('ok', "Work order {$kode} dibuat. Tugaskan mekanik.");
    }

    public function woShow(WorkOrder $wo)
    {
        return view('sim.wo', [
            'wo' => $wo->load(['vehicle.user', 'booking.branch', 'parts.part', 'mechanic']),
            'payment' => $wo->payment,
            'mechanics' => User::where('role', 'staff')->orderBy('name')->get(),
            'parts' => Part::where('stock', '>', 0)->orderBy('name')->get(),
        ]);
    }

    public function woUpdate(Request $r, WorkOrder $wo)
    {
        $d = $r->validate([
            'mechanic_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'staff')],
            'status' => 'required|in:' . implode(',', WorkOrder::STATUSES),
            'km_out' => 'nullable|integer|min:' . $wo->km_in . '|max:2000000',
            'labor_cost' => 'required|integer|min:0|max:100000000',
            'notes' => 'nullable|string|max:1000',
        ], ['mechanic_id.exists' => 'Mekanik tidak valid.', 'km_out.min' => 'Kilometer keluar tidak boleh lebih kecil dari kilometer masuk (' . $wo->km_in . ').']);
        if ($wo->status === 'diambil') {
            return back()->withErrors(['status' => 'Work order sudah diambil pelanggan dan tidak bisa diubah lagi.']);
        }
        if ($wo->finished_at && in_array($d['status'], ['antri', 'dikerjakan'])) {
            return back()->withErrors(['status' => 'Work order yang sudah selesai tidak bisa dikembalikan ke antrean.']);
        }
        $inv = $wo->payment;
        if ($inv && $inv->status === 'paid' && (int) $d['labor_cost'] !== (int) $wo->labor_cost) {
            return back()->withErrors(['labor_cost' => 'Tagihan servis sudah dibayar, biaya jasa tidak bisa diubah.']);
        }
        if ($d['status'] === 'diambil' && ! PaymentService::lunas($wo)) {
            return back()->withErrors(['status' => 'Tagihan servis belum lunas. Minta pelanggan membayar online, atau catat pembayaran tunai di bagian Pembayaran.']);
        }
        $wo->fill($d);
        $wo->setStatus($d['status']);
        if ($wo->finished_at) PaymentService::invoiceForWorkOrder($wo->fresh());   // sinkronkan nominal tagihan bila biaya jasa berubah
        // // selesai: km garasi, odometer, booking, dan prediksi ikut diperbarui
        return back()->with('ok', 'Work order diperbarui.');
    }

    /** Papan antrean: geser status satu tahap (antri → dikerjakan → selesai → diambil). */
    public function woAdvance(WorkOrder $wo)
    {
        $next = ['antri' => 'dikerjakan', 'dikerjakan' => 'selesai', 'selesai' => 'diambil'][$wo->status] ?? null;
        abort_unless($next, 422, 'Status sudah final.');
        if ($next === 'selesai' && ! $wo->km_out) {
            return redirect()->route('sim.wo.show', $wo)->with('ok', 'Isi kilometer keluar dulu, lalu ubah status menjadi selesai.');
        }
        if ($next === 'diambil' && ! PaymentService::lunas($wo)) {
            return redirect()->route('sim.wo.show', $wo)->withErrors(['status' => 'Tagihan servis belum lunas. Minta pelanggan membayar online, atau catat pembayaran tunai.']);
        }
        $wo->setStatus($next);
        return back()->with('ok', "{$wo->code} → {$next}.");
    }

    public function woAddPart(Request $r, WorkOrder $wo)
    {
        if (in_array($wo->status, ['selesai', 'diambil'])) {
            return back()->withErrors(['qty' => 'Work order sudah selesai. Suku cadang tidak bisa ditambahkan lagi.']);
        }
        $d = $r->validate(['part_id' => 'required|exists:parts,id', 'qty' => 'required|integer|min:1|max:1000']);
        $part = Part::findOrFail($d['part_id']);
        if ($d['qty'] > $part->stock) {
            return back()->withErrors(['qty' => "Stok {$part->name} hanya {$part->stock}."]);
        }
        WorkOrderPart::create(['work_order_id' => $wo->id, 'part_id' => $part->id, 'qty' => $d['qty'], 'price' => $part->unit_price]);
        $part->mutasi('keluar', $d['qty'], "Dipakai di {$wo->code}", $wo->id);
        return back()->with('ok', 'Suku cadang ditambahkan, stok inventaris berkurang.');
    }

    // ---------- Inventaris ----------
    public function inventory(Request $r)
    {
        $s = trim((string) $r->input('q'));
        return view('sim.inventaris', [
            'parts' => Part::when($s !== '', fn ($q) => $q->where(fn ($x) => $x->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")))
                ->orderByRaw('stock <= min_stock desc')->orderBy('name')->get(),
            'pos' => PurchaseOrder::with('part')->latest()->limit(30)->get(),
            'allParts' => Part::orderBy('name')->get(),
            'edit' => $r->filled('edit') ? Part::find($r->input('edit')) : null,
            'moves' => StockMovement::with(['part', 'user'])->latest()->limit(40)->get(),
        ]);
    }

    public function partStore(Request $r)
    {
        $r->merge(['supplier_phone' => Validasi::cleanPhone($r->input('supplier_phone'))]);
        $d = $r->validate([
            'sku' => ['required', 'max:40', 'regex:/^[A-Za-z0-9\-_.]+$/', 'unique:parts,sku'], 'name' => 'required|string|max:120',
            'stock' => 'required|integer|min:0|max:1000000', 'min_stock' => 'required|integer|min:0|max:1000000',
            'unit_price' => 'required|integer|min:0|max:1000000000', 'supplier' => 'nullable|string|max:120',
            'supplier_phone' => ['nullable', 'regex:' . Validasi::PHONE],
        ], ['sku.regex' => 'SKU hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.', 'sku.unique' => 'SKU ini sudah dipakai item lain.', 'supplier_phone.regex' => Validasi::PHONE_MSG]);
        $part = Part::create($d);
        if ($part->stock > 0) StockMovement::create(['part_id' => $part->id, 'type' => 'masuk', 'qty' => $part->stock, 'note' => 'Stok awal', 'user_id' => auth()->id()]);
        $part->buatDrafPoJikaMenipis();
        return back()->with('ok', 'Suku cadang ditambahkan.');
    }

    public function restock(Request $r, Part $part)
    {
        $d = $r->validate(['qty' => 'required|integer|min:1|max:100000']);
        $part->mutasi('masuk', $d['qty'], 'Restok manual');
        return back()->with('ok', "Stok {$part->name} bertambah {$d['qty']}.");
    }

    public function poAction(PurchaseOrder $po, string $aksi)
    {
        if ($aksi === 'kirim' && $po->status === 'draf') {
            $po->update(['status' => 'dikirim', 'sent_at' => now()]);
        } elseif ($aksi === 'terima' && $po->status === 'dikirim') {
            $po->part->mutasi('masuk', $po->qty, "{$po->po_number} diterima");
            $po->update(['status' => 'diterima', 'received_at' => now()]);
        } elseif ($aksi === 'hapus' && $po->status === 'draf') {
            $po->delete();
        } else {
            abort(422, 'Aksi tidak valid untuk status PO ini.');
        }
        return back()->with('ok', 'Purchase order diperbarui.');
    }

    // ---------- CMS ----------
    public function cms(Request $r)
    {
        $s = trim((string) $r->input('q'));
        return view('sim.cms', [
            'vehicles' => Vehicle::when($s !== '', fn ($q) => $q->where(fn ($x) => $x->where('brand', 'like', "%{$s}%")->orWhere('model', 'like', "%{$s}%")->orWhere('variant', 'like', "%{$s}%")))->latest()->get(),
            'posts' => Post::latest()->get(),
        ]);
    }

    public function vehicleForm(?Vehicle $vehicle = null)
    {
        return view('sim.kendaraan-form', ['v' => $vehicle ?? new Vehicle(['year' => date('Y'), 'transmission' => 'Automatic', 'fuel' => 'Bensin', 'kondisi' => 'baru', 'status' => 'tersedia'])]);
    }

    public function vehicleSave(Request $r, ?Vehicle $vehicle = null)
    {
        $d = $r->validate([
            'brand' => 'required|max:50', 'model' => 'required|max:50', 'variant' => 'nullable|max:80',
            'year' => 'required|integer|min:1990|max:' . (date('Y') + 1), 'price' => 'required|integer|min:1000|max:20000000000',
            'transmission' => 'required|in:Automatic,Manual', 'fuel' => 'required|max:20', 'body_type' => 'required|max:30',
            'color' => 'nullable|max:30', 'mileage' => 'nullable|integer|min:0', 'kondisi' => 'required|in:baru,bekas',
            'status' => 'required|in:tersedia,dipesan,terjual', 'description' => 'nullable|string',
            'colors' => 'nullable|string|max:255', 'engine_cc' => 'nullable|integer|min:0', 'power_hp' => 'nullable|integer|min:0', 'torque_nm' => 'nullable|integer|min:0',
            'seats' => 'nullable|integer|min:1|max:20', 'drivetrain' => 'nullable|in:FWD,RWD,AWD,4WD', 'fuel_consumption' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=300,min_height=200,max_width=8000,max_height=8000',
        ], ['image.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).', 'image.max' => 'Ukuran foto maksimal 5 MB.', 'image.dimensions' => 'Dimensi foto harus antara 300x200 dan 8000x8000 piksel.']);
        $d['mileage'] = $d['mileage'] ?? 0;
        $d['featured'] = $r->boolean('featured');
        unset($d['image']);

        // Foto di-crop tengah ke 4:3 (1200x900) agar tata letak semua kartu seragam.
        if ($r->hasFile('image')) {
            $d['image'] = ImageService::store($r->file('image'), 'vehicles', 1200, 900);
            ImageService::delete($vehicle?->image);
        } elseif ($vehicle && $r->boolean('remove_image')) {
            ImageService::delete($vehicle->image);
            $d['image'] = null;
        }
        if ($vehicle) {
            $vehicle->update($d);
        } else {
            MessageTemplate::cloneGeneralTo(Vehicle::create($d)); // mobil baru langsung punya set template sendiri
        }
        return redirect()->route('sim.cms')->with('ok', 'Kendaraan disimpan.');
    }

    public function vehicleDelete(Vehicle $vehicle)
    {
        $aktif = $vehicle->prospects()->whereIn('status', ['baru', 'dihubungi', 'survei'])->count();
        if ($aktif) {
            return back()->withErrors(['hapus' => "Unit ini masih punya {$aktif} prospek aktif di CRM. Selesaikan prospeknya dulu, atau ubah status unit menjadi terjual."]);
        }
        ImageService::delete($vehicle->image);
        $vehicle->delete();
        return back()->with('ok', 'Kendaraan dihapus dari katalog.');
    }

    public function postStore(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|max:150', 'type' => 'required|in:promo,berita,banner', 'body' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=300,min_height=200,max_width=8000,max_height=8000',
        ], ['image.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).', 'image.max' => 'Ukuran foto maksimal 5 MB.', 'image.dimensions' => 'Dimensi foto harus antara 300x200 dan 8000x8000 piksel.']);
        unset($d['image']);
        // Foto banner/promo/berita disimpan utuh (hanya dikecilkan), tidak dipotong.
        if ($r->hasFile('image')) $d['image'] = ImageService::storeFit($r->file('image'), 'posts');
        Post::create($d);
        return back()->with('ok', 'Konten dibuat.');
    }

    public function postToggle(Post $post)
    {
        $post->update(['is_published' => ! $post->is_published]);
        return back();
    }

    public function postDelete(Post $post)
    {
        ImageService::delete($post->image);
        $post->delete();
        return back()->with('ok', 'Konten dihapus.');
    }

    // ---------- CRM: detail prospek, interaksi, pelanggan terdaftar ----------
    public function prospect(Prospect $prospect)
    {
        return view('sim.crm-prospek', [
            'p' => $prospect->load('vehicle'),
            'payments' => $prospect->payments()->latest()->get(),
            'tpl' => $this->renderedTemplates($prospect->vehicle_id, MessageBuilder::vars($prospect, auth()->user())),
            'logs' => CrmInteraction::with('staff')->where('prospect_id', $prospect->id)->latest()->get(),
        ]);
    }

    public function interaction(Request $r)
    {
        $d = $r->validate([
            'prospect_id' => 'nullable|exists:prospects,id', 'customer_id' => 'nullable|exists:users,id',
            'type' => 'required|in:telepon,whatsapp,kunjungan,survei,catatan', 'note' => 'required|string|max:1000',
        ]);
        abort_if(empty($d['prospect_id']) && empty($d['customer_id']), 422);
        CrmInteraction::create($d + ['staff_id' => $r->user()->id]);
        return back()->with('ok', 'Interaksi dicatat.');
    }

    public function customers(Request $r)
    {
        $s = trim((string) $r->input('q'));
        $users = User::where('role', 'customer')
            ->when($s !== '', fn ($q) => $q->where(fn ($x) => $x->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->withCount(['garage', 'bookings', 'prospects'])->latest()->limit(100)->get();
        return view('sim.pelanggan', ['users' => $users]);
    }

    public function customer(User $user)
    {
        abort_unless($user->role === 'customer', 404);
        $garage = $user->garage()->get();
        return view('sim.pelanggan-detail', [
            'u' => $user, 'garage' => $garage,
            'tpl' => $this->renderedTemplates(null, MessageBuilder::vars(null, auth()->user(), $user)),
            'orders' => WorkOrder::with('vehicle')->whereIn('garage_vehicle_id', $garage->pluck('id'))->whereNotNull('finished_at')->latest('finished_at')->limit(15)->get(),
            'prospects' => $user->prospects()->with('vehicle')->latest()->get(),
            'logs' => CrmInteraction::with('staff')->where('customer_id', $user->id)->latest()->get(),
        ]);
    }

    public function vehiclePrice(Request $r, Vehicle $vehicle)
    {
        $vehicle->update($r->validate(['price' => 'required|integer|min:1000|max:20000000000'], ['price.min' => 'Harga tidak masuk akal (minimal Rp 1.000).', 'price.max' => 'Harga terlalu besar.']));
        return back()->with('ok', "Harga {$vehicle->title} diperbarui.");
    }

    // ---------- WhatsApp dari CRM & template pesan ----------
    private function renderedTemplates(?int $vehicleId, array $vars): array
    {
        return MessageTemplate::resolve($vehicleId)
            ->map(fn ($t) => ['title' => $t->title, 'text' => MessageBuilder::render($t->body, $vars)])->values()->all();
    }

    public function waSend(Request $r)
    {
        $d = $r->validate([
            'prospect_id' => 'nullable|exists:prospects,id', 'customer_id' => 'nullable|exists:users,id',
            'message' => 'required|string|max:1500', 'mode' => 'required|in:api,manual', 'sensitive' => 'nullable|boolean',
        ]);
        abort_if(empty($d['prospect_id']) && empty($d['customer_id']), 422);

        $prospect = ! empty($d['prospect_id']) ? Prospect::find($d['prospect_id']) : null;
        $customer = ! empty($d['customer_id']) ? User::find($d['customer_id']) : null;
        $phone = $prospect?->phone ?? $customer?->phone;
        abort_unless($phone, 422, 'Nomor WhatsApp tidak tersedia.');
        if (! preg_match('/^62\d{8,13}$/', WhatsAppService::normalize($phone))) {
            return back()->withInput($r->boolean('sensitive') ? $r->except('message') : $r->all())->withErrors(['wa' => "Nomor WhatsApp tidak valid ({$phone}). Perbaiki nomor di data pelanggan/prospek."]);
        }

        $status = 'manual'; $detail = '';
        if ($d['mode'] === 'api') {
            $res = WhatsAppService::deliver($phone, $d['message'], [], true);
            $status = $res['status']; $detail = $res['detail'];
        }

        CrmInteraction::create([
            'prospect_id' => $prospect?->id, 'customer_id' => $prospect ? null : $customer?->id, 'staff_id' => $r->user()->id,
            'type' => 'whatsapp', 'note' => '[' . ($status === 'manual' ? 'dikirim manual' : $status) . '] ' . ($r->boolean('sensitive') ? 'Kata sandi sementara dikirim (isi pesan disembunyikan).' : $d['message']),
        ]);
        if ($prospect && $prospect->status === 'baru' && in_array($status, ['terkirim', 'manual'])) $prospect->update(['status' => 'dihubungi']);

        if ($status === 'gagal') {
            return back()->withInput($r->boolean('sensitive') ? $r->except('message') : $r->all())->withErrors(['wa' => 'Pesan gagal dikirim lewat API. Gunakan tombol "Buka di WhatsApp" atau periksa konfigurasi WA di .env. Detail: ' . $detail]);
        }
        return back()->with('ok', match ($status) {
            'terkirim' => 'Pesan WhatsApp terkirim ke ' . $phone . '.',
            'simulasi' => 'Mode uji (WA_DRIVER=log): pesan dicatat tetapi tidak dikirim.',
            default => 'Pengiriman manual dicatat di riwayat interaksi.',
        });
    }

    public function templates(Request $r)
    {
        $m = $r->input('mobil');
        return view('sim.template', [
            'templates' => MessageTemplate::with('vehicle')
                ->when($m === 'umum', fn ($q) => $q->whereNull('vehicle_id'))
                ->when($m && $m !== 'umum', fn ($q) => $q->where('vehicle_id', (int) $m))
                ->orderByRaw('vehicle_id is null desc')->orderBy('vehicle_id')->orderBy('id')->get(),
            'vehicles' => Vehicle::orderBy('brand')->orderBy('model')->get(),
            'edit' => $r->filled('edit') ? MessageTemplate::find($r->input('edit')) : null,
            'purposes' => MessageTemplate::PURPOSES, 'mobil' => $m,
        ]);
    }

    public function templateSave(Request $r)
    {
        $d = $r->validate([
            'id' => 'nullable|exists:message_templates,id', 'vehicle_id' => 'nullable|exists:vehicles,id',
            'purpose' => 'required|in:' . implode(',', array_keys(MessageTemplate::PURPOSES)),
            'title' => 'required|max:120', 'body' => 'required|string|max:1500',
        ]);
        $data = Arr::except($d, ['id']);
        $data['vehicle_id'] = $data['vehicle_id'] ?: null;
        ! empty($d['id']) ? MessageTemplate::find($d['id'])->update($data) : MessageTemplate::create($data);
        return redirect()->route('sim.template', ['mobil' => $data['vehicle_id'] ?: 'umum'])->with('ok', 'Template disimpan.');
    }

    public function templateDelete(MessageTemplate $template)
    {
        $template->delete();
        return back()->with('ok', 'Template dihapus.');
    }

    public function templateGenerate()
    {
        $n = 0;
        foreach (Vehicle::all() as $v) $n += MessageTemplate::cloneGeneralTo($v);
        return back()->with('ok', "{$n} template khusus mobil dibuat (hanya untuk jenis yang belum ada).");
    }

    /** Admin membuat kata sandi sementara untuk pelanggan yang lupa; wajib diganti saat login berikutnya. */
    public function customerResetPassword(Request $r, User $user)
    {
        abort_unless($user->role === 'customer', 404);
        $r->validate(['admin_password' => 'required|current_password'], ['admin_password.required' => 'Masukkan kata sandi Anda untuk konfirmasi.', 'admin_password.current_password' => 'Kata sandi admin salah.']);
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $pw = '';
        for ($i = 0; $i < 10; $i++) $pw .= $alphabet[random_int(0, strlen($alphabet) - 1)];

        $user->forceFill(['password' => $pw, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        CrmInteraction::create(['customer_id' => $user->id, 'staff_id' => auth()->id(), 'type' => 'catatan', 'note' => 'Kata sandi pelanggan direset oleh admin (kata sandi sementara dibuat).']);

        return redirect()->route('sim.pelanggan.show', $user)->with('temp_password', $pw);
    }

    // ---------- Item inventaris: ubah, hapus, koreksi ----------
    public function partUpdate(Request $r, Part $part)
    {
        $r->merge(['supplier_phone' => Validasi::cleanPhone($r->input('supplier_phone'))]);
        $d = $r->validate([
            'sku' => ['required', 'max:40', 'regex:/^[A-Za-z0-9\-_.]+$/', Rule::unique('parts', 'sku')->ignore($part->id)],
            'name' => 'required|string|max:120', 'min_stock' => 'required|integer|min:0|max:1000000',
            'unit_price' => 'required|integer|min:0|max:1000000000', 'supplier' => 'nullable|string|max:120',
            'supplier_phone' => ['nullable', 'regex:' . Validasi::PHONE],
        ], ['sku.regex' => 'SKU hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.', 'sku.unique' => 'SKU ini sudah dipakai item lain.', 'supplier_phone.regex' => Validasi::PHONE_MSG]);
        $part->update($d);
        $part->refresh()->buatDrafPoJikaMenipis();
        return redirect()->route('sim.inventaris')->with('ok', 'Item diperbarui.');
    }

    public function partDelete(Part $part)
    {
        $dipakai = WorkOrderPart::where('part_id', $part->id)->count();
        if ($dipakai) {
            return back()->withErrors(['hapus' => "Item {$part->name} tercatat di {$dipakai} pemakaian work order, jadi tidak bisa dihapus (riwayat servis akan rusak). Jika sudah tidak dijual, koreksi stoknya menjadi 0."]);
        }
        if ($part->purchaseOrders()->where('status', 'dikirim')->exists()) {
            return back()->withErrors(['hapus' => 'Masih ada PO berstatus dikirim untuk item ini. Selesaikan dulu penerimaannya.']);
        }
        $nama = $part->name;
        $part->delete();
        return redirect()->route('sim.inventaris')->with('ok', "Item {$nama} dihapus.");
    }

    public function partAdjust(Request $r, Part $part)
    {
        $d = $r->validate(['qty' => 'required|integer|not_in:0|between:-100000,100000', 'note' => 'required|string|max:150'], ['qty.not_in' => 'Selisih tidak boleh 0.', 'note.required' => 'Alasan koreksi wajib diisi.']);
        if ($part->stock + $d['qty'] < 0) {
            return back()->withErrors(['qty' => "Koreksi membuat stok negatif (stok saat ini {$part->stock})."]);
        }
        $part->mutasi('koreksi', $d['qty'], 'Koreksi: ' . $d['note']);
        return back()->with('ok', 'Stok dikoreksi.');
    }

    // ---------- Purchase order: buat, ubah, kirim ke supplier ----------
    private function poMessage(PurchaseOrder $po): string
    {
        $p = $po->part;
        return "Yth. " . ($p->supplier ?: 'Supplier') . ",\nKami dari Mejeng Auto ingin memesan:\n- Barang: {$p->name} ({$p->sku})\n- Jumlah: {$po->qty} unit\n- No. PO: {$po->po_number}\n"
            . ($po->note ? "- Catatan: {$po->note}\n" : '') . "\nMohon konfirmasi ketersediaan, harga, dan estimasi pengiriman. Terima kasih.";
    }

    public function poShow(PurchaseOrder $po)
    {
        $po->load('part');
        return view('sim.po', ['po' => $po, 'msg' => $this->poMessage($po)]);
    }

    public function poStore(Request $r)
    {
        $d = $r->validate(['part_id' => 'required|exists:parts,id', 'qty' => 'required|integer|min:1|max:100000', 'note' => 'nullable|string|max:200']);
        $po = PurchaseOrder::create($d + ['status' => 'draf']);
        return redirect()->route('sim.po.show', $po)->with('ok', 'Draf PO dibuat. Periksa, lalu kirim ke supplier.');
    }

    public function poUpdate(Request $r, PurchaseOrder $po)
    {
        abort_unless($po->status === 'draf', 422, 'Hanya draf PO yang bisa diubah.');
        $po->update($r->validate(['qty' => 'required|integer|min:1|max:100000', 'note' => 'nullable|string|max:200']));
        return back()->with('ok', 'Draf PO diperbarui.');
    }

    public function poSend(Request $r, PurchaseOrder $po)
    {
        abort_unless(in_array($po->status, ['draf', 'dikirim']), 422, 'PO ini sudah selesai.');
        $d = $r->validate(['mode' => 'required|in:api,manual', 'message' => 'required|string|max:1500']);

        if ($d['mode'] === 'api') {
            $phone = $po->part->supplier_phone;
            if (! $phone) return back()->withErrors(['wa' => 'Nomor WhatsApp supplier belum diisi. Isi lewat menu Inventaris → Ubah item.']);
            if (! preg_match('/^62\d{8,13}$/', WhatsAppService::normalize($phone))) return back()->withErrors(['wa' => "Nomor WhatsApp supplier tidak valid ({$phone})."]);
            $res = WhatsAppService::deliver($phone, $d['message'], [], true);
            if ($res['status'] === 'gagal') return back()->withErrors(['wa' => 'Gagal mengirim lewat API. Gunakan "Buka di WhatsApp". Detail: ' . $res['detail']]);
            if ($res['status'] === 'simulasi') return back()->with('ok', 'Mode uji (WA_DRIVER=log): pesan tidak dikirim, status PO tidak diubah.');
        }
        if ($po->status === 'draf') $po->update(['status' => 'dikirim', 'sent_at' => now()]);
        return back()->with('ok', $d['mode'] === 'api' ? 'PO terkirim ke supplier lewat WhatsApp.' : 'PO ditandai sudah dikirim ke supplier.');
    }
}
