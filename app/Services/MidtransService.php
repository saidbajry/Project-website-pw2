<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Klien Midtrans (Snap) tanpa paket tambahan: membuat token Snap, membaca status,
 * memverifikasi tanda tangan notifikasi, dan memetakan status Midtrans ke status internal.
 */
class MidtransService
{
    public static function configured(): bool
    {
        return filled(config('midtrans.server_key')) && filled(config('midtrans.client_key'));
    }

    public static function snapJs(): string
    {
        return config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private static function snapUrl(): string
    {
        return config('midtrans.is_production') ? 'https://app.midtrans.com/snap/v1/transactions' : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private static function apiBase(): string
    {
        return config('midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    private static function http()
    {
        return Http::withBasicAuth((string) config('midtrans.server_key'), '')->acceptJson()->timeout(20);
    }

    /** Rincian item. Jumlah semua item harus sama dengan gross_amount, kalau tidak dipakai satu item. */
    public static function items(Payment $p): array
    {
        $items = [];
        if ($p->type === 'servis' && $p->workOrder) {
            $wo = $p->workOrder->loadMissing('parts.part');
            if ($wo->labor_cost > 0) $items[] = ['id' => 'JASA', 'price' => (int) $wo->labor_cost, 'quantity' => 1, 'name' => 'Jasa servis'];
            foreach ($wo->parts as $line) {
                $items[] = ['id' => Str::limit((string) ($line->part->sku ?? 'PART'), 50, ''), 'price' => (int) $line->price, 'quantity' => (int) $line->qty, 'name' => Str::limit((string) ($line->part->name ?? 'Suku cadang'), 50, '')];
            }
        }
        $sum = array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $items));
        if (! $items || $sum !== (int) $p->amount) {
            $items = [['id' => Str::upper($p->type), 'price' => (int) $p->amount, 'quantity' => 1, 'name' => Str::limit($p->label, 50, '')]];
        }
        return $items;
    }

    /** Membuat token Snap bila belum ada atau sudah kedaluwarsa (order_id baru dibuat tiap percobaan). */
    public static function ensureSnap(Payment $p): void
    {
        if ($p->snap_token && $p->snap_expires_at && $p->snap_expires_at->isFuture()) return;
        if ($p->snap_token) {            // token lama kedaluwarsa -> pakai order_id baru
            $p->attempt++;
            $p->save();
            $p->refreshOrderId();
        }

        $hours = max((int) config('midtrans.expiry_hours'), 1);
        $payload = [
            'transaction_details' => ['order_id' => $p->order_id, 'gross_amount' => (int) $p->amount],
            'item_details' => self::items($p),
            'customer_details' => array_filter([
                'first_name' => Str::limit($p->customerName(), 50, ''),
                'email' => $p->user?->email ?? $p->prospect?->email,
                'phone' => $p->customerPhone(),
            ]),
            'expiry' => ['unit' => 'hours', 'duration' => $hours],
            'callbacks' => ['finish' => $p->url],
        ];

        $res = self::http()->post(self::snapUrl(), $payload);
        if (! $res->successful() || ! $res->json('token')) {
            Log::warning('Midtrans: gagal membuat token Snap', ['order_id' => $p->order_id, 'http' => $res->status(), 'body' => $res->body()]);
            throw new \RuntimeException($res->json('error_messages.0') ?? ('HTTP ' . $res->status()));
        }
        $p->update(['snap_token' => $res->json('token'), 'snap_expires_at' => now()->addHours($hours - 1 > 0 ? $hours - 1 : 1)]);
    }

    /** Status terkini dari Midtrans (null bila belum ada transaksi / tidak valid). */
    public static function status(Payment $p): ?array
    {
        if (! self::configured() || ! $p->order_id) return null;
        $res = self::http()->get(self::apiBase() . '/v2/' . rawurlencode($p->order_id) . '/status');
        $j = $res->json();
        if (! is_array($j) || empty($j['transaction_status'])) return null;
        if (! empty($j['signature_key']) && ! self::validSignature($j)) return null;
        return $j;
    }

    public static function cancel(Payment $p): void
    {
        if (! self::configured() || ! $p->snap_token) return;
        try { self::http()->post(self::apiBase() . '/v2/' . rawurlencode($p->order_id) . '/cancel'); } catch (\Throwable $e) { report($e); }
    }

    /** SHA512(order_id + status_code + gross_amount + server_key) harus sama dengan signature_key. */
    public static function validSignature(array $n): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) if (! isset($n[$k])) return false;
        $expected = hash('sha512', $n['order_id'] . $n['status_code'] . $n['gross_amount'] . config('midtrans.server_key'));
        return hash_equals($expected, strtolower((string) $n['signature_key']));
    }

    /** Terapkan notifikasi/status Midtrans ke pembayaran (idempoten, status lunas tidak diturunkan kecuali refund). */
    public static function apply(Payment $p, array $n): void
    {
        $s = $n['transaction_status'] ?? '';
        $fraud = $n['fraud_status'] ?? null;
        $new = match (true) {
            $s === 'settlement' => 'paid',
            $s === 'capture' => $fraud === 'challenge' ? 'pending' : ($fraud === 'deny' ? 'failed' : 'paid'),
            $s === 'pending' => 'pending',
            in_array($s, ['deny', 'failure']) => 'failed',
            $s === 'cancel' => 'cancelled',
            $s === 'expire' => 'expired',
            in_array($s, ['refund', 'partial_refund', 'chargeback']) => 'refunded',
            default => $p->status,
        };
        if ($p->status === 'paid' && $new !== 'refunded') $new = 'paid';

        $p->fill([
            'status' => $new,
            'payment_type' => $n['payment_type'] ?? $p->payment_type,
            'transaction_id' => $n['transaction_id'] ?? $p->transaction_id,
            'fraud_status' => $fraud ?? $p->fraud_status,
            'raw' => $n,
        ]);
        $becamePaid = $new === 'paid' && ! $p->paid_at;
        if ($becamePaid) $p->paid_at = now();
        $p->save();
        if ($becamePaid) PaymentService::onPaid($p);
    }
}
