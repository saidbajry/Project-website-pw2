<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $guarded = [];
    protected $casts = ['sent_at' => 'datetime', 'received_at' => 'datetime'];

    protected static function booted(): void
    {
        static::created(function (PurchaseOrder $po) {
            if (! $po->po_number) {
                $po->po_number = 'PO-' . now()->format('ym') . '-' . str_pad((string) $po->id, 4, '0', STR_PAD_LEFT);
                $po->saveQuietly();
            }
        });
    }

    public function part() { return $this->belongsTo(Part::class); }
}
