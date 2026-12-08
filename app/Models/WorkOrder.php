<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkOrder extends Model
{
    public const STATUSES = ['antri', 'dikerjakan', 'selesai', 'diambil'];

    protected $guarded = [];
    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];

    /** Ubah status; saat selesai: update km garasi, riwayat odometer, booking, dan prediksi servis. */
    public function setStatus(string $status): void
    {
        $this->status = $status;
        if ($status === 'dikerjakan' && ! $this->started_at) $this->started_at = now();

        if (in_array($status, ['selesai', 'diambil']) && ! $this->finished_at) {
            $this->finished_at = now();
            $this->km_out = $this->km_out ?: $this->km_in;
            $g = $this->vehicle;
            $g->update(['current_km' => max($this->km_out, $g->current_km), 'last_service_km' => $this->km_out, 'last_service_date' => today()]);
            OdometerLog::create(['garage_vehicle_id' => $g->id, 'km' => $this->km_out, 'recorded_on' => today(), 'source' => 'servis']);
            $this->booking?->update(['status' => 'selesai']);
            \App\Services\ServicePredictor::refresh($g->fresh());
            $this->loadMissing(['parts', 'vehicle.user']);
            \App\Services\PaymentService::invoiceForWorkOrder($this);   // tagihan dibuat saat servis dinyatakan selesai
        }
        $this->save();
    }

    public function payment() { return $this->hasOne(Payment::class)->where('type', 'servis')->latestOfMany(); }
    public function vehicle() { return $this->belongsTo(GarageVehicle::class, 'garage_vehicle_id'); }
    public function booking() { return $this->belongsTo(ServiceBooking::class, 'service_booking_id'); }
    public function mechanic() { return $this->belongsTo(User::class, 'mechanic_id'); }
    public function parts() { return $this->hasMany(WorkOrderPart::class); }

    public function getPartsTotalAttribute(): int
    {
        return (int) $this->parts->sum(fn ($p) => $p->qty * $p->price);
    }

    public function getTotalAttribute(): int { return $this->labor_cost + $this->parts_total; }
}
