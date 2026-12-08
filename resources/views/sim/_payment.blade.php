{{-- Panel pembayaran: $payment (Payment) --}}
@php($pending = $payment->status === 'pending')
<div class="card compact">
  <div class="card-h"><div><span class="eyebrow">{{ $payment->label }}</span><h2 style="margin:4px 0 0">@rp($payment->amount)</h2></div><span class="badge {{ $payment->badge_class }}">{{ $payment->status_text }}</span></div>
  <div class="kv">
    <div><span>Nomor</span><b>{{ $payment->order_id }}</b></div>
    <div><span>Pelanggan</span><b>{{ $payment->customerName() }}</b></div>
    <div><span>Metode</span><b>{{ $payment->payment_type ? str_replace('_',' ',$payment->payment_type) : '-' }}</b></div>
    <div><span>Dibayar</span><b>{{ $payment->paid_at?->translatedFormat('d M Y H:i') ?? '-' }}</b></div>
  </div>
  <p class="small mute" style="margin:10px 0 0">{{ $payment->description }}@if($payment->recorder) · dicatat tunai oleh {{ $payment->recorder->name }}@endif</p>
  <div class="actions" style="margin-top:12px">
    @php($wa = \App\Services\WhatsAppService::normalize((string) $payment->customerPhone()))
    <button type="button" class="btn btn-sm" onclick="navigator.clipboard.writeText('{{ $payment->url }}').then(()=>{this.textContent='Tautan tersalin'})">Salin tautan</button>
    <a class="btn btn-sm" href="{{ $payment->url }}" target="_blank" rel="noopener">Buka halaman bayar</a>
    @if($pending)
      <form method="POST" action="{{ route('sim.pembayaran.kirim',$payment) }}">@csrf<button class="btn btn-sm btn-primary">Kirim via WhatsApp</button></form>
      <a class="btn btn-sm" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo '.$payment->customerName().', berikut tagihan '.$payment->label.' dari Mejeng Auto sebesar Rp '.number_format($payment->amount,0,',','.').'. Bayar online: '.$payment->url) }}">Buka di WhatsApp</a>
      <form method="POST" action="{{ route('sim.pembayaran.sinkron',$payment) }}">@csrf<button class="btn btn-sm">Cek status</button></form>
      <details class="pop"><summary class="btn btn-sm">Catat tunai</summary>
        <form method="POST" action="{{ route('sim.pembayaran.tunai',$payment) }}" class="pop-box">@csrf
          <p class="small mute" style="margin:0 0 8px">Pelanggan membayar tunai/transfer langsung ke kasir. Masukkan kata sandi Anda untuk konfirmasi.</p>
          <input name="note" maxlength="150" placeholder="Catatan (opsional)" style="margin-bottom:8px">
          <input type="password" name="admin_password" placeholder="Kata sandi Anda" required autocomplete="current-password" style="margin-bottom:8px">
          <button class="btn btn-sm btn-primary btn-block">Tandai lunas</button>
        </form></details>
      <form method="POST" action="{{ route('sim.pembayaran.batal',$payment) }}" onsubmit="return confirm('Batalkan tagihan ini? Tautan bayar tidak bisa dipakai lagi.')">@csrf<button class="btn btn-sm btn-danger">Batalkan</button></form>
    @endif
  </div>
</div>
