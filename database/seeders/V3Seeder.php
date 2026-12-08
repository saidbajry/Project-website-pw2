<?php

namespace Database\Seeders;

use App\Models\{CrmInteraction, GarageVehicle, OdometerLog, Part, Prospect, StockMovement, Vehicle};
use App\Services\ServicePredictor;
use Illuminate\Database\Seeder;

/** Idempoten: aman dijalankan berulang (php artisan db:seed --class=V3Seeder). Spesifikasi di bawah adalah contoh, ubah di Manajemen CMS. */
class V3Seeder extends Seeder
{
    public function run(): void
    {
        $spec = [
            'Innova Zenix' => [1987, 152, 188, 7, 'FWD', 21.1], 'Fortuner' => [2755, 204, 500, 7, '4WD', 11.5],
            'CR-V' => [1498, 193, 243, 5, 'FWD', 14.0], 'Xpander' => [1499, 104, 141, 7, 'FWD', 15.4],
            'Ertiga' => [1462, 102, 138, 7, 'FWD', 19.8], 'Creta' => [1497, 115, 144, 5, 'FWD', 15.0],
            'Terios' => [1496, 104, 136, 7, 'RWD', 14.0], 'Brio' => [1199, 90, 110, 5, 'FWD', 22.0],
        ];
        foreach (Vehicle::all() as $v) {
            $s = $spec[$v->model] ?? null;
            $upd = [];
            if (! $v->colors) $upd['colors'] = trim(($v->color ? $v->color . ', ' : '') . 'Putih, Hitam, Silver', ', ');
            if ($s && $v->engine_cc === null) $upd += ['engine_cc' => $s[0], 'power_hp' => $s[1], 'torque_nm' => $s[2], 'seats' => $s[3], 'drivetrain' => $s[4], 'fuel_consumption' => $s[5]];
            if ($upd) $v->update($upd);
        }

        foreach (GarageVehicle::all() as $g) {
            if (! $g->odometers()->exists()) {
                if ($g->last_service_date && $g->last_service_km > 0) {
                    OdometerLog::create(['garage_vehicle_id' => $g->id, 'km' => $g->last_service_km, 'recorded_on' => $g->last_service_date, 'source' => 'servis']);
                }
                OdometerLog::create(['garage_vehicle_id' => $g->id, 'km' => $g->current_km, 'recorded_on' => today(), 'source' => 'garasi']);
            }
            ServicePredictor::refresh($g->fresh());
        }

        foreach (Part::all() as $p) {
            if (! $p->movements()->exists() && $p->stock > 0) StockMovement::create(['part_id' => $p->id, 'type' => 'masuk', 'qty' => $p->stock, 'note' => 'Stok awal']);
        }

        if (! CrmInteraction::exists() && ($pr = Prospect::first())) {
            CrmInteraction::create(['prospect_id' => $pr->id, 'type' => 'telepon', 'note' => 'Menghubungi calon pembeli, menjelaskan simulasi cicilan dan promo DP.']);
        }
    }
}
