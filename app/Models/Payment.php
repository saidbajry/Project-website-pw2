<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payment extends Model
{
    public const TYPES = [
        'servis' => 'Pelunasan servis', 'tanda_jadi' => 'Tanda jadi mobil', 'dp' => 'Uang muka (DP)',
        'pelunasan' => 'Pelunasan mobil', 'lainnya' => 'Lainnya',
    ];
    public const STATUS_LABEL = ['pending' => 'menunggu', 'paid' => 'lunas', 'failed' => 'gagal', 'expired' => 'kedaluwarsa', 'cancelled' => 'dibatalkan', 'refunded' => 'dikembalikan'];

    protected $guarded = [];
    protected $casts = ['snap_expires_at' => 'datetime', 'paid_at' => 'datetime', 'raw' => 'array'];

    protected static function booted(): void
    {
        static::creating(function (Payment $p) {
            $p->public_token = $p->public_token ?: Str::random(40);
        });
        static::created(function (Payment $p) {
            if (! $p->order_id) $p->refreshOrderId();
        });
    }

    public function refreshOrderId(): void
    {
        $this->order_id = 'MJG-' . $this->id . '-' . $this->attempt;
        $this->saveQuietly();
    }

    public function workOrder() { return $this->belongsTo(WorkOrder::class); }
    public function prospect() { return $this->belongsTo(Prospect::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }

    public function getLabelAttribute(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getStatusTextAttribute(): string { return self::STATUS_LABEL[$this->status] ?? $this->status; }
    public function getUrlAttribute(): string { return route('bayar', $this->public_token); }
    public function getBadgeClassAttribute(): string
    {
        return ['paid' => 'b-selesai', 'pending' => 'b-menunggu', 'refunded' => 'b-dikirim'][$this->status] ?? 'b-batal';
    }
    public function isPaid(): bool { return $this->status === 'paid'; }

    public function customerName(): string
    {
        return $this->user?->name ?? $this->prospect?->name ?? $this->workOrder?->vehicle?->user?->name ?? 'Pelanggan';
    }

    public function customerPhone(): ?string
    {
        return $this->user?->phone ?? $this->prospect?->phone ?? $this->workOrder?->vehicle?->user?->phone;
    }
}
