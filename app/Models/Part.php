<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Part extends Model
{
    protected $guarded = [];

    public function isLow(): bool { return $this->stock <= $this->min_stock; }

    /** Buat draf PO otomatis bila stok menyentuh batas minimum. */
    public function buatDrafPoJikaMenipis(): void
    {
        if (! $this->isLow()) return;
        if (PurchaseOrder::where('part_id', $this->id)->whereIn('status', ['draf', 'dikirim'])->exists()) return;
        PurchaseOrder::create(['part_id' => $this->id, 'qty' => max($this->min_stock * 3 - $this->stock, 1)]);
    }

    public function movements() { return $this->hasMany(StockMovement::class); }

    /** Ubah stok sekaligus catat mutasi. $type: masuk | keluar | koreksi (koreksi boleh negatif). */
    public function mutasi(string $type, int $qty, ?string $note = null, ?int $workOrderId = null): void
    {
        $delta = $type === 'keluar' ? -abs($qty) : ($type === 'masuk' ? abs($qty) : $qty);
        $this->increment('stock', $delta);
        StockMovement::create([
            'part_id' => $this->id, 'type' => $type, 'qty' => $type === 'keluar' ? abs($qty) : $qty,
            'note' => $note, 'work_order_id' => $workOrderId, 'user_id' => auth()->id(),
        ]);
        if ($delta < 0) $this->refresh()->buatDrafPoJikaMenipis();
    }

    public function purchaseOrders() { return $this->hasMany(PurchaseOrder::class); }
}
