<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class MessageTemplate extends Model
{
    public const PURPOSES = [
        'sapa' => 'Sapaan pertama', 'kredit' => 'Info kredit & cicilan', 'ketersediaan' => 'Ketersediaan unit',
        'testdrive' => 'Ajak test drive', 'followup' => 'Follow-up', 'deal' => 'Konfirmasi pemesanan',
    ];

    protected $guarded = [];

    public function vehicle() { return $this->belongsTo(Vehicle::class); }

    /** Template untuk satu mobil: versi khusus mobil menggantikan versi umum dengan jenis yang sama. */
    public static function resolve(?int $vehicleId): Collection
    {
        $all = static::whereNull('vehicle_id')->orderBy('id')->get();
        if ($vehicleId) $all = $all->concat(static::where('vehicle_id', $vehicleId)->orderBy('id')->get());
        $byPurpose = $all->keyBy('purpose');
        return collect(array_keys(self::PURPOSES))->map(fn ($k) => $byPurpose[$k] ?? null)->filter()->values();
    }

    /** Salin semua template umum menjadi template khusus mobil (bisa diedit per mobil). */
    public static function cloneGeneralTo(Vehicle $v): int
    {
        $n = 0;
        foreach (static::whereNull('vehicle_id')->get() as $t) {
            $row = static::firstOrCreate(['vehicle_id' => $v->id, 'purpose' => $t->purpose], ['title' => $t->title, 'body' => $t->body]);
            if ($row->wasRecentlyCreated) $n++;
        }
        return $n;
    }
}
