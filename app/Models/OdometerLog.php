<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OdometerLog extends Model
{
    protected $guarded = [];
    protected $casts = ['recorded_on' => 'date'];

    public function vehicle() { return $this->belongsTo(GarageVehicle::class, 'garage_vehicle_id'); }
}
