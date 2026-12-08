<?php

namespace App\Services;

use App\Models\CrmInteraction;
use App\Models\Payment;
use App\Models\Prospect;
use App\Models\WorkOrder;

/** Aturan bisnis pembayaran: kapan tagihan dibuat, kapan dianggap lunas, dan efek setelah lunas. */
class PaymentService
{
    public static function rp(int $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    /** Tagihan pelunasan servis: dibuat otomatis saat work order selesai. Total diperbarui bila masih menunggu. */
    public static function invoiceForWorkOrder(WorkOrder $wo): ?Payment
    {
        $wo->loadMissing(['parts.part', 'vehicle.user']);
        $total = (int) $wo->total;
        if ($total <= 0) return null;

        $p = Payment::where('work_order_id', $wo->id)->where('type', 'servis')->latest('id')->first();
        if ($p) {
            if ($p->status === 'pending' && (int) $p->amount !== $total) {
                $p->attempt++;
                $p->fill(['amount' => $total, 'snap_token' => null, 'snap_expires_at' => null])->save();
                $p->refreshOrderId();   // nominal berubah -> order_id baru agar token Snap baru bisa dibuat
            }
            return $p;
        }

        $p = Payment::create([
            'type' => 'servis', 'work_order_id' => $wo->id, 'user_id' => $wo->vehicle->user_id, 'amount' => $total,
            'description' => "Servis {$wo->vehicle->name} ({$wo->vehicle->plate}) - {$wo->code}",
        ]);
        self::notifyCustomer($p, "Halo {$p->customerName()}, servis {$wo->vehicle->name} ({$wo->vehicle->plate}) sudah selesai. Tagihan " . self::rp($total) . ". Bayar online (QRIS, transfer, kartu, e-wallet): {$p->url} atau langsung di kasir. Terima kasih.");
        return $p;
    }

    /** Tanda jadi pembelian mobil (dipakai ulang bila sudah ada yang menunggu atau lunas). */
    public static function bookingFee(Prospect $p): Payment
    {
        $existing = Payment::where('prospect_id', $p->id)->where('type', 'tanda_jadi')->whereIn('status', ['pending', 'paid'])->latest('id')->first();
        if ($existing) return $existing;
        $price = (int) ($p->vehicle?->price ?? PHP_INT_MAX);
        $fee = min((int) config('midtrans.booking_fee'), $price);
        return self::custom($p, 'tanda_jadi', $fee, 'Metode ' . ($p->metode === 'tunai' ? 'tunai' : 'kredit'));
    }

    public static function custom(Prospect $p, string $type, int $amount, ?string $note = null): Payment
    {
        $p->loadMissing('vehicle');
        $label = Payment::TYPES[$type] ?? $type;
        return Payment::create([
            'type' => $type, 'prospect_id' => $p->id, 'user_id' => $p->user_id, 'amount' => $amount,
            'description' => trim("{$label} {$p->vehicle?->title} - {$p->name}" . ($note ? " ({$note})" : '')),
        ]);
    }

    /** Servis dianggap lunas bila tidak ada tagihan (total 0) atau tagihannya sudah dibayar. */
    public static function lunas(WorkOrder $wo): bool
    {
        $inv = Payment::where('work_order_id', $wo->id)->where('type', 'servis')->latest('id')->first();
        return ! $inv || $inv->status === 'paid';
    }

    public static function markCash(Payment $p, int $staffId, ?string $note = null): void
    {
        if ($p->status === 'paid') return;
        $p->update(['status' => 'paid', 'payment_type' => 'tunai', 'paid_at' => now(), 'recorded_by' => $staffId, 'raw' => ['catatan' => $note, 'dicatat_oleh' => $staffId]]);
        self::onPaid($p->fresh());
    }

    public static function notifyCustomer(Payment $p, string $message): void
    {
        $user = $p->user;
        if (! $user || ! $user->phone || ! $user->wa_optin || config('mejeng.wa_driver') === 'log') return;
        WhatsAppService::send($user->phone, $message, [], true);   // gagal kirim dicatat di log, tidak mengganggu alur
    }

    /** Efek setelah pembayaran lunas. */
    public static function onPaid(Payment $p): void
    {
        $amount = self::rp((int) $p->amount);
        $via = $p->payment_type ?: 'online';

        if ($p->prospect_id && ($prospect = $p->prospect)) {
            CrmInteraction::create(['prospect_id' => $prospect->id, 'type' => 'catatan', 'note' => "Pembayaran {$p->label} {$amount} diterima ({$via})."]);
            if ($p->type === 'tanda_jadi' && $prospect->vehicle && $prospect->vehicle->status === 'tersedia') {
                $prospect->vehicle->update(['status' => 'dipesan']);   // unit ditahan setelah tanda jadi lunas
            }
            if (config('mejeng.wa_admin_number')) {
                WhatsAppService::send(config('mejeng.wa_admin_number'), "Pembayaran masuk: {$p->label} {$amount}\nDari: {$prospect->name} ({$prospect->phone})\nUnit: {$prospect->vehicle?->title}\nBuka: " . route('sim.crm.prospek', $prospect), [], true);
            }
        }
        if ($p->work_order_id && $p->user_id) {
            CrmInteraction::create(['customer_id' => $p->user_id, 'type' => 'catatan', 'note' => "Pembayaran servis {$amount} diterima ({$via}): {$p->description}"]);
        }
    }
}
