@extends('layouts.app')
@section('title', 'Purchase order')
@section('sub', $po->po_number.' · '.$po->part->name)
@section('actions')<a class="btn btn-sm" href="{{ route('sim.inventaris') }}#po">← Inventaris</a> <button type="button" class="btn btn-sm" onclick="window.print()">Cetak</button>@endsection
@section('content')
@php($phone = $po->part->supplier_phone)
<div class="split">
  <div class="card compact">
    <div class="card-h"><h2>{{ $po->po_number }}</h2><span class="badge b-{{ $po->status }}">{{ $po->status }}</span></div>
    <div class="kv">
      <div><span>Supplier</span><b>{{ $po->part->supplier ?: '-' }}</b></div>
      <div><span>WhatsApp supplier</span><b>{{ $phone ?: 'belum diisi' }}</b></div>
      <div><span>Item</span><b>{{ $po->part->name }}</b></div>
      <div><span>SKU</span><b>{{ $po->part->sku }}</b></div>
      <div><span>Jumlah</span><b>{{ $po->qty }} unit</b></div>
      <div><span>Harga satuan</span><b>@rp($po->part->unit_price)</b></div>
      <div><span>Estimasi total</span><b>@rp($po->part->unit_price * $po->qty)</b></div>
      <div><span>Dibuat</span><b>{{ $po->created_at->translatedFormat('d M Y H:i') }}</b></div>
      <div><span>Dikirim</span><b>{{ $po->sent_at?->translatedFormat('d M Y H:i') ?? '-' }}</b></div>
      <div><span>Diterima</span><b>{{ $po->received_at?->translatedFormat('d M Y H:i') ?? '-' }}</b></div>
    </div>
    @if($po->note)<p class="small mute" style="margin:10px 0 0">Catatan: {{ $po->note }}</p>@endif
  </div>
  @if($po->status==='draf')
  <aside class="card compact no-print" style="align-self:start">
    <h3>Ubah draf</h3>
    <form method="POST" action="{{ route('sim.po.ubah',$po) }}">@csrf @method('PUT')
      <div class="field"><label for="qty">Jumlah</label><input id="qty" type="number" name="qty" min="1" max="100000" value="{{ old('qty',$po->qty) }}" required></div>
      <div class="field"><label for="note">Catatan</label><input id="note" name="note" maxlength="200" value="{{ old('note',$po->note) }}"></div>
      <button class="btn btn-sm btn-block">Simpan draf</button>
    </form>
  </aside>
  @endif
</div>

@if(in_array($po->status,['draf','dikirim']))
<div class="card compact no-print" id="kirim">
  <div class="card-h"><h2>Kirim ke supplier</h2><span class="small mute">{{ $po->status==='dikirim' ? 'Sudah dikirim. Kirim ulang bila perlu.' : 'Pesan bisa diedit sebelum dikirim.' }}</span></div>
  <form method="POST" action="{{ route('sim.po.kirim',$po) }}">@csrf
    <div class="field"><label for="po-msg">Pesan</label><textarea id="po-msg" name="message" rows="7" required>{{ old('message',$msg) }}</textarea></div>
    <div class="actions">
      <button class="btn btn-primary" name="mode" value="api" @disabled(!$phone) title="{{ $phone ? '' : 'Isi nomor WhatsApp supplier dulu' }}">Kirim via WhatsApp API</button>
      <a class="btn" id="po-open" target="_blank" rel="noopener" href="#">Buka di WhatsApp</a>
      <button class="btn btn-sm" name="mode" value="manual" onclick="return confirm('Tandai PO ini sudah dikirim ke supplier?')">Tandai sudah dikirim</button>
    </div>
    @unless($phone)<p class="small mute" style="margin-top:10px">Nomor WhatsApp supplier belum diisi. Isi lewat <a href="{{ route('sim.inventaris',['edit'=>$po->part_id]) }}#baru">Ubah item</a>, atau pakai &ldquo;Buka di WhatsApp&rdquo; lalu pilih kontaknya sendiri.</p>@endunless
  </form>
  <script>
  (function () {
    var msg = document.getElementById('po-msg'), open = document.getElementById('po-open'), phone = @json($phone ? \App\Services\WhatsAppService::normalize($phone) : '');
    function link() { open.href = 'https://wa.me/' + phone + '?text=' + encodeURIComponent(msg.value); }
    msg.addEventListener('input', link); link();
  })();
  </script>
</div>
@endif
@endsection
