<?php

namespace App\Console\Commands;

use App\Models\GarageVehicle;
use App\Services\ServicePredictor;
use Illuminate\Console\Command;

class HitungPrediksiServis extends Command
{
    protected $signature = 'servis:hitung-prediksi';
    protected $description = 'Mesin kalkulasi prediksi: hitung ulang jadwal servis semua kendaraan pelanggan';

    public function handle(): int
    {
        $n = 0;
        GarageVehicle::chunkById(200, function ($rows) use (&$n) {
            foreach ($rows as $v) { ServicePredictor::refresh($v); $n++; }
        });
        $this->info("Prediksi dihitung ulang: {$n} kendaraan");
        return self::SUCCESS;
    }
}
