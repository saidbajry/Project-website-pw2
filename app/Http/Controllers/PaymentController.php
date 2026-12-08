<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\Request;

/** Halaman bayar publik (lewat tautan token), webhook Midtrans, dan daftar tagihan pelanggan. */
class PaymentController extends Controller
{
    private function byToken(string $token): Payment
    {
        return Payment::where('public_token', $token)->with(['workOrder.vehicle.user', 'prospect.vehicle', 'user'])->firstOrFail();
    }

    private function amountMatches(Payment $p, array $n): bool
    {
        return isset($n['gross_amount']) && (int) round((float) $n['gross_amount']) === (int) $p->amount;
    }

    public function show(string $token)
    {
        $p = $this->byToken($token);
        $error = null;
        if ($p->status === 'pending') {
            if (! MidtransService::configured()) {
                $error = 'Pembayaran online belum dikonfigurasi (MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env).';
            } else {
                try { MidtransService::ensureSnap($p); } catch (\Throwable $e) { report($e); $error = 'Gagal menghubungi Midtrans: ' . $e->getMessage(); }
            }
        }
        return view('pay.show', ['p' => $p->fresh(['workOrder.vehicle', 'prospect.vehicle', 'user']), 'error' => $error, 'items' => MidtransService::items($p)]);
    }

    /** Dipanggil setelah popup Snap ditutup: sinkronkan status langsung dari Midtrans (berguna di localhost tanpa webhook). */
    
public function check(string $token)
{
    $p = $this->byToken($token);

    // SIMULASI PEMBAYARAN OTOMATIS (KHUSUS LOCAL)
    if (
        config('midtrans.auto_paid') &&
        app()->environment('local') &&
        $p->status === 'pending'
    ) {
        $n = [
            'order_id' => $p->order_id,
            'status_code' => '200',
            'gross_amount' => number_format(
                (float) $p->amount,
                2,
                '.',
                ''
            ),
            'transaction_status' => 'settlement',
            'transaction_id' => 'SIM-' . $p->id . '-' . time(),
            'payment_type' => 'simulation',
            'fraud_status' => 'accept',
        ];

        MidtransService::apply($p, $n);

        return redirect()
            ->route('bayar', $token)
            ->with('success', 'Pembayaran berhasil disimulasikan!');
    }

    // Pengecekan status Midtrans normal
    $n = MidtransService::status($p);

    if ($n && $this->amountMatches($p, $n)) {
        MidtransService::apply($p, $n);
    }

    return redirect()->route('bayar', $token);
}


    public function again(string $token)
    {
        $p = $this->byToken($token);
        abort_unless(in_array($p->status, ['failed', 'expired']), 422, 'Tagihan ini tidak bisa dibuat ulang.');
        $p->attempt++;
        $p->update(['status' => 'pending', 'snap_token' => null, 'snap_expires_at' => null]);
        $p->refreshOrderId();
        return redirect()->route('bayar', $token);
    }

    /** Webhook (HTTP notification) Midtrans: tanda tangan dan nominal diverifikasi sebelum status diterapkan. */
    public function notify(Request $r)
    {
        $n = $r->json()->all();
        if (! MidtransService::validSignature($n)) return response('invalid signature', 403);

        if (! preg_match('/^MJG-(\d+)-\d+$/', (string) $n['order_id'], $m) || ! ($p = Payment::find((int) $m[1]))) {
            return response('ok');           // order bukan milik sistem ini; jawab 200 agar tidak dikirim ulang
        }
        if (! $this->amountMatches($p, $n)) return response('amount mismatch', 422);

        MidtransService::apply($p, $n);
        return response('OK');
    }

    /** Daftar tagihan milik pelanggan yang sedang masuk. */
    public function index(Request $r)
    {
        return view('pelanggan.tagihan', ['payments' => Payment::where('user_id', $r->user()->id)->latest()->limit(100)->get()]);
    }
}