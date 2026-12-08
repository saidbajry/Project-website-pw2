<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\GarageVehicle;
use App\Models\OdometerLog;
use App\Models\Payment;
use App\Models\ReminderLog;
use App\Models\ServiceBooking;
use App\Models\WorkOrder;
use App\Services\ServicePredictor;
use Illuminate\Http\Request;
use App\Support\Validasi;

class CustomerController extends Controller
{
    public function dashboard(Request $r)
    {
        $u = $r->user();
        $garage = $u->garage()->get();
        return view('pelanggan.dashboard', [
            'garage' => $garage,
            'tagihan' => Payment::where('user_id', $u->id)->where('status', 'pending')->latest()->get(),
            'bookings' => $u->bookings()->with(['vehicle', 'branch'])->whereIn('status', ['menunggu', 'dikonfirmasi'])->orderBy('booking_date')->get(),
            'reminders' => ReminderLog::whereIn('garage_vehicle_id', $garage->pluck('id'))->latest()->take(4)->get(),
            'prospects' => $u->prospects()->with('vehicle')->latest()->take(3)->get(),
            'history' => WorkOrder::with('vehicle')->whereIn('garage_vehicle_id', $garage->pluck('id'))->whereNotNull('finished_at')->latest('finished_at')->take(3)->get(),
        ]);
    }

    // ----- Garasi digital -----
    public function garage(Request $r)
    {
        return view('pelanggan.garasi', ['garage' => $r->user()->garage()->get()]);
    }

    public function garageStore(Request $r)
    {
        $r->merge(['plate' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $r->input('plate'))))]);
        $d = $r->validate([
            'plate' => ['required', 'max:20', 'regex:/^[A-Z]{1,2} ?\d{1,4} ?[A-Z]{0,3}$/', 'unique:garage_vehicles,plate'],
            'name' => 'required|string|max:100',
            'year' => 'nullable|integer|min:1980|max:' . (date('Y') + 1),
            'current_km' => 'required|integer|min:0|max:2000000',
            'avg_km_per_month' => 'required|integer|min:1|max:20000',
            'last_service_date' => 'nullable|date|before_or_equal:today',
            'last_service_km' => 'nullable|integer|min:0|lte:current_km',
        ], ['plate.regex' => 'Plat nomor tidak valid. Contoh: B 1234 XYZ.', 'plate.unique' => 'Plat nomor ini sudah terdaftar.']);
        $d['plate'] = strtoupper($d['plate']);
        $d['last_service_km'] = $d['last_service_km'] ?? 0;
        $g = $r->user()->garage()->create($d);
        // Riwayat odometer = data historis untuk menghitung rata-rata km/hari
        if ($g->last_service_date && $g->last_service_km > 0) {
            OdometerLog::create(['garage_vehicle_id' => $g->id, 'km' => $g->last_service_km, 'recorded_on' => $g->last_service_date, 'source' => 'servis']);
        }
        OdometerLog::create(['garage_vehicle_id' => $g->id, 'km' => $g->current_km, 'recorded_on' => today(), 'source' => 'garasi']);
        ServicePredictor::refresh($g->fresh());
        return back()->with('ok', 'Kendaraan ditambahkan ke garasi digital.');
    }

    public function garageKm(Request $r, GarageVehicle $garasi)
    {
        abort_unless($garasi->user_id === $r->user()->id, 403);
        $d = $r->validate(['current_km' => 'required|integer|min:' . $garasi->current_km . '|max:2000000'], ['current_km.min' => 'Kilometer tidak boleh lebih kecil dari catatan sebelumnya (' . $garasi->current_km . ' km).']);
        $garasi->update($d);
        OdometerLog::create(['garage_vehicle_id' => $garasi->id, 'km' => $d['current_km'], 'recorded_on' => today(), 'source' => 'garasi']);
        ServicePredictor::refresh($garasi->fresh());
        return back()->with('ok', 'Kilometer diperbarui. Prediksi servis dihitung ulang.');
    }

    // ----- Booking servis -----
    public function booking(Request $r)
    {
        return view('pelanggan.booking', [
            'garage' => $r->user()->garage()->get(),
            'branches' => Branch::orderBy('name')->get(),
            'bookings' => $r->user()->bookings()->with(['vehicle', 'branch'])->latest('booking_date')->take(20)->get(),
        ]);
    }

    public function bookingStore(Request $r)
    {
        $d = $r->validate([
            'garage_vehicle_id' => 'required|exists:garage_vehicles,id',
            'branch_id' => 'required|exists:branches,id',
            'service_type' => 'required|in:' . implode(',', config('mejeng.service_types')),
            'booking_date' => 'required|date|after_or_equal:today|before_or_equal:' . now()->addDays(90)->toDateString(),
            'booking_time' => 'required|in:' . implode(',', config('mejeng.slots')),
            'complaint' => 'nullable|string|max:500',
        ]);
        abort_unless(GarageVehicle::whereKey($d['garage_vehicle_id'])->where('user_id', $r->user()->id)->exists(), 403);

        $terisi = ServiceBooking::where('branch_id', $d['branch_id'])->where('booking_date', $d['booking_date'])
            ->where('booking_time', $d['booking_time'])->where('status', '!=', 'batal')->count();
        if ($terisi >= config('mejeng.slot_capacity')) {
            return back()->withInput()->withErrors(['booking_time' => 'Slot jam ini sudah penuh. Pilih jam atau cabang lain.']);
        }

        if ($r->user()->bookings()->where('garage_vehicle_id', $d['garage_vehicle_id'])->where('booking_date', $d['booking_date'])->where('status', '!=', 'batal')->exists()) {
            return back()->withInput()->withErrors(['booking_date' => 'Anda sudah punya booking untuk kendaraan ini pada tanggal tersebut.']);
        }
        if ($r->user()->bookings()->whereIn('status', ['menunggu', 'dikonfirmasi'])->count() >= 5) {
            return back()->withInput()->withErrors(['booking_date' => 'Batas booking aktif adalah 5. Batalkan atau tunggu booking sebelumnya selesai.']);
        }

        $r->user()->bookings()->create($d);
        return redirect()->route('pelanggan.booking')->with('ok', 'Booking terkirim. Tunggu konfirmasi dari bengkel.');
    }

    public function bookingCancel(Request $r, ServiceBooking $booking)
    {
        abort_unless($booking->user_id === $r->user()->id && in_array($booking->status, ['menunggu', 'dikonfirmasi']), 403);
        $booking->update(['status' => 'batal']);
        return back()->with('ok', 'Booking dibatalkan.');
    }

    // ----- Riwayat & prediksi -----
    public function history(Request $r)
    {
        $ids = $r->user()->garage()->pluck('id');
        return view('pelanggan.riwayat', [
            'orders' => WorkOrder::with(['vehicle', 'parts.part', 'mechanic'])->whereIn('garage_vehicle_id', $ids)->whereNotNull('finished_at')->latest('finished_at')->get(),
        ]);
    }

    public function prediction(Request $r)
    {
        return view('pelanggan.prediksi', ['garage' => $r->user()->garage()->get()]);
    }

    // ----- Profil pelanggan -----
    public function profile(Request $r)
    {
        return view('pelanggan.profil', ['u' => $r->user()]);
    }

    public function profileUpdate(Request $r)
    {
        $r->merge(['phone' => Validasi::cleanPhone($r->input('phone'))]);
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[\pL\s\.\'\-]+$/u'],
            'email' => 'required|email:rfc|max:150|unique:users,email,' . $r->user()->id,
            'phone' => ['required', 'regex:' . Validasi::PHONE],
        ], ['phone.regex' => Validasi::PHONE_MSG, 'name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.']);
        $d['wa_optin'] = $r->boolean('wa_optin');
        $r->user()->update($d);
        return back()->with('ok', 'Profil diperbarui.');
    }

    /** Ketersediaan slot per cabang dan tanggal. */
    public function slots(Request $r)
    {
        $d = $r->validate(['branch_id' => 'required|exists:branches,id', 'date' => 'required|date']);
        $used = ServiceBooking::where('branch_id', $d['branch_id'])->where('booking_date', $d['date'])->where('status', '!=', 'batal')
            ->selectRaw('booking_time, count(*) c')->groupBy('booking_time')->pluck('c', 'booking_time');
        return response()->json(collect(config('mejeng.slots'))
            ->map(fn ($t) => ['time' => $t, 'left' => max(config('mejeng.slot_capacity') - ($used[$t] ?? 0), 0)])->values());
    }
}
