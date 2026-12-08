<?php

namespace App\Services;

use App\Models\GarageVehicle;
use Carbon\Carbon;

/**
 * Mesin Kalkulasi Prediksi.
 * Rata-rata jarak tempuh harian dihitung dari riwayat odometer (servis + pembaruan km pelanggan);
 * bila data historis belum cukup, dipakai estimasi manual km/bulan dari garasi digital.
 */
class ServicePredictor
{
    /** @return array{0: float, 1: string} [km per hari, sumber] */
    public static function avgPerDay(GarageVehicle $v): array
    {
        $logs = $v->odometers()->orderBy('recorded_on')->orderBy('km')->get(['km', 'recorded_on']);
        if ($logs->count() >= 2) {
            $first = $logs->first(); $last = $logs->last();
            $days = (int) floor($first->recorded_on->copy()->startOfDay()->diffInDays($last->recorded_on->copy()->startOfDay()));
            $km = $last->km - $first->km;
            if ($days >= 14 && $km > 0) return [round($km / $days, 2), 'riwayat servis'];
        }
        return [round(max($v->avg_km_per_month, 1) / 30, 2), 'estimasi manual'];
    }

    public static function predict(GarageVehicle $v): array
    {
        $today = Carbon::today();
        [$kmPerDay, $sumber] = self::avgPerDay($v);
        $kmPerDay = max($kmPerDay, 0.1);

        $targetKm = $v->last_service_km + $v->interval_km;
        $kmLeft = $targetKm - $v->current_km;
        $daysByKm = $kmLeft <= 0 ? 0 : (int) ceil($kmLeft / $kmPerDay);

        $base = $v->last_service_date ? Carbon::parse($v->last_service_date) : $today;
        $dateByTime = $base->copy()->addMonths($v->interval_months)->startOfDay();
        $daysByTime = (int) floor($today->diffInDays($dateByTime, false));

        $days = max(min($daysByKm, $daysByTime), 0);
        $status = $days <= 0 ? 'terlambat' : ($days <= 14 ? 'mendekati' : 'aman');
        $span = max($v->interval_km, 1);

        return [
            'hari' => $days,
            'tanggal' => $today->copy()->addDays($days),
            'target_km' => $targetKm,
            'sisa_km' => max($kmLeft, 0),
            'status' => $status,
            'progress' => (int) max(0, min(100, round(($v->current_km - $v->last_service_km) / $span * 100))),
            'km_per_hari' => $kmPerDay,
            'sumber' => $sumber,
        ];
    }

    /** Hitung ulang dan simpan hasilnya (dipakai job terjadwal dan setiap ada pembaruan km). */
    public static function refresh(GarageVehicle $v): array
    {
        $p = self::predict($v);
        $v->forceFill([
            'avg_km_per_day' => $p['km_per_hari'], 'predicted_date' => $p['tanggal']->toDateString(),
            'days_left' => $p['hari'], 'pred_status' => $p['status'], 'predicted_at' => now(),
        ])->saveQuietly();
        return $p;
    }
}
