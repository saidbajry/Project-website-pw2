<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Prospect;
use App\Services\MidtransService;
use App\Services\PaymentService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

/** Pengelolaan pembayaran oleh staf: daftar, tagihan manual, catat tunai, batalkan, kirim tautan. */
class StaffPaymentController extends Controller
{
    public function index(Request $r)
    {
        $status = $r->input('status');
        $q = Payment::with(['workOrder.vehicle', 'prospect.vehicle', 'user'])
            ->when(in_array($status, array_keys(Payment::STATUS_LABEL)), fn ($x) => $x->where('status', $status));
        return view('sim.pembayaran', [
            'payments' => $q->latest()->limit(150)->get(),
            'status' => $status,
            'counts' => Payment::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'menunggu' => (int) Payment::where('status', 'pending')->sum('amount'),
            'lunasBulanIni' => (int) Payment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
        ]);
    }

    public function show(Payment $payment)
    {
        return view('sim.pembayaran-detail', ['payment' => $payment->load(['workOrder.vehicle', 'prospect.vehicle', 'user', 'recorder'])]);
    }

    public function storeForProspect(Request $r, Prospect $prospect)
    {
        $d = $r->validate([
            'type' => 'required|in:tanda_jadi,dp,pelunasan,lainnya',
            'amount' => 'required|integer|min:10000|max:500000000',
            'note' => 'nullable|string|max:150',
        ], ['amount.min' => 'Nominal minimal Rp 10.000.', 'amount.max' => 'Nominal maksimal Rp 500.000.000 per tagihan (batas metode pembayaran online).']);
        $p = PaymentService::custom($prospect, $d['type'], (int) $d['amount'], $d['note'] ?? null);
        return redirect()->route('sim.pembayaran.show', $p)->with('ok', 'Tagihan dibuat. Kirim tautannya ke pelanggan.');
    }

    public function markCash(Request $r, Payment $payment)
    {
        abort_unless($payment->status === 'pending', 422, 'Hanya tagihan yang menunggu yang bisa dicatat tunai.');
        $d = $r->validate(['admin_password' => 'required|current_password', 'note' => 'nullable|string|max:150'],
            ['admin_password.required' => 'Masukkan kata sandi Anda untuk konfirmasi.', 'admin_password.current_password' => 'Kata sandi admin salah.']);
        MidtransService::cancel($payment);   // tutup tautan online agar tidak terbayar ganda
        PaymentService::markCash($payment, $r->user()->id, $d['note'] ?? null);
        return back()->with('ok', 'Pembayaran tunai dicatat. Tagihan lunas.');
    }

    public function cancel(Payment $payment)
    {
        abort_unless($payment->status === 'pending', 422, 'Hanya tagihan yang menunggu yang bisa dibatalkan.');
        MidtransService::cancel($payment);
        $payment->update(['status' => 'cancelled']);
        return back()->with('ok', 'Tagihan dibatalkan.');
    }

    public function sync(Payment $payment)
    {
        $n = MidtransService::status($payment);
        if (! $n) return back()->with('ok', 'Belum ada transaksi di Midtrans untuk tagihan ini.');
        if ((int) round((float) ($n['gross_amount'] ?? 0)) !== (int) $payment->amount) return back()->withErrors(['pay' => 'Nominal di Midtrans tidak cocok dengan tagihan.']);
        MidtransService::apply($payment, $n);
        return back()->with('ok', 'Status disinkronkan: ' . $payment->fresh()->status_text . '.');
    }

    public function send(Payment $payment)
    {
        abort_unless($payment->status === 'pending', 422, 'Tagihan ini tidak bisa dikirim lagi.');
        $phone = $payment->customerPhone();
        if (! $phone || ! preg_match('/^62\d{8,13}$/', WhatsAppService::normalize($phone))) {
            return back()->withErrors(['pay' => 'Nomor WhatsApp pelanggan tidak valid atau belum ada.']);
        }
        $msg = "Halo {$payment->customerName()}, berikut tagihan {$payment->label} dari Mejeng Auto sebesar " . PaymentService::rp((int) $payment->amount) . ". Bayar online (QRIS, transfer bank, kartu, e-wallet): {$payment->url}";
        $res = WhatsAppService::deliver($phone, $msg, [], true);
        return match ($res['status']) {
            'terkirim' => back()->with('ok', 'Tautan pembayaran terkirim lewat WhatsApp.'),
            'simulasi' => back()->with('ok', 'Mode uji (WA_DRIVER=log): pesan tidak dikirim. Gunakan tombol "Buka di WhatsApp".'),
            default => back()->withErrors(['pay' => 'Gagal mengirim lewat API. Gunakan "Buka di WhatsApp". Detail: ' . $res['detail']]),
        };
    }
}
