@extends('layouts.app')
@section('title', 'Prospek: '.$p->name)
@section('sub', ($p->vehicle?->title ?? 'Tanpa unit').' · '.$p->phone)
@section('actions')<a class="btn btn-sm" href="{{ route('sim.crm') }}">← Daftar prospek</a>@endsection
@section('content')
<div data-tabs="prospek">
  <div class="card compact">
    <div class="person" style="gap:14px;flex-wrap:wrap">
      <span class="avatar lg">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>
      <div style="flex:1;min-width:180px"><b style="font-size:1.05rem">{{ $p->name }}</b><div class="small mute">{{ $p->phone }}@if($p->email) · {{ $p->email }}@endif · masuk {{ $p->created_at->translatedFormat('d M Y H:i') }}</div></div>
      <form method="POST" action="{{ route('sim.crm.update',$p) }}">@csrf @method('PATCH')<select name="status" class="sel-sm" aria-label="Status prospek" onchange="this.form.submit()">@foreach(\App\Models\Prospect::STATUSES as $s)<option @selected($p->status===$s)>{{ $s }}</option>@endforeach</select></form>
      <button type="button" class="btn btn-sm btn-primary" data-goto="wa">Kirim WhatsApp</button>
    </div>
    <div class="kv" style="margin-top:12px">
      <div><span>Unit</span><b>{{ $p->vehicle?->title ?? '-' }}</b></div>
      <div><span>Harga</span><b>{{ $p->vehicle ? \App\Services\MessageBuilder::rp($p->vehicle->price) : '-' }}</b></div>
      <div><span>DP</span><b>@rp($p->down_payment)</b></div>
      <div><span>Tenor</span><b>{{ $p->tenor }} bln</b></div>
      <div><span>Metode</span><b>{{ ($p->metode ?? 'kredit') === 'tunai' ? 'Tunai' : 'Kredit' }}</b></div>
      <div><span>Cicilan</span><b>@if(($p->metode ?? 'kredit') === 'tunai')-@else @rp($p->installment)@endif</b></div>
    </div>
    @if($p->notes)<p class="small mute" style="margin:10px 0 0">Catatan: {{ $p->notes }}</p>@endif
  </div>
  <div class="seg no-print" role="tablist" style="margin-bottom:12px">
    <button type="button" data-tab="wa">WhatsApp</button><button type="button" data-tab="riwayat">Riwayat<span class="n">{{ $logs->count() }}</span></button><button type="button" data-tab="catat">Catat interaksi</button><button type="button" data-tab="bayar">Pembayaran<span class="n">{{ $payments->count() }}</span></button>
  </div>
  <div class="card compact" style="min-height:120px">
    <div data-panel="wa">@include('sim._wa', ['phone'=>$p->phone,'name'=>$p->name,'tpl'=>$tpl,'prospectId'=>$p->id,'bare'=>true])</div>
    <div data-panel="riwayat">
      @forelse($logs as $l)<div class="rowline"><div style="min-width:0"><span class="badge">{{ $l->type }}</span> <span class="small">{{ \Illuminate\Support\Str::limit($l->note, 200) }}</span><div class="small mute">{{ $l->staff->name ?? 'sistem' }}</div></div><span class="small mute nowrap">{{ $l->created_at->translatedFormat('d M H:i') }}</span></div>
      @empty<p class="mute small">Belum ada interaksi tercatat.</p>@endforelse
    </div>
    <div data-panel="catat">
      <form method="POST" action="{{ route('sim.crm.interaksi') }}" class="inline-form" style="align-items:flex-start">@csrf<input type="hidden" name="prospect_id" value="{{ $p->id }}">
        <select name="type" class="sel-sm" aria-label="Jenis">@foreach(['telepon','whatsapp','kunjungan','survei','catatan'] as $t)<option>{{ $t }}</option>@endforeach</select>
        <input name="note" placeholder="Catatan interaksi" required style="min-height:36px"><button class="btn btn-sm btn-primary">Simpan</button></form>
    </div>
    <div data-panel="bayar">
      <form method="POST" action="{{ route('sim.pembayaran.prospek',$p) }}" class="acts wrap" style="justify-content:flex-start;margin-bottom:12px">@csrf
        <select name="type" class="sel-sm" aria-label="Jenis tagihan"><option value="tanda_jadi">Tanda jadi</option><option value="dp">Uang muka (DP)</option><option value="pelunasan">Pelunasan</option><option value="lainnya">Lainnya</option></select>
        <input type="number" name="amount" min="10000" max="500000000" step="1000" placeholder="Nominal (Rp)" required style="min-height:32px;width:170px;font-size:.82rem;border-radius:999px;padding:.2rem .8rem">
        <input name="note" maxlength="150" placeholder="Catatan (opsional)" style="min-height:32px;width:200px;font-size:.82rem;border-radius:999px;padding:.2rem .8rem">
        <button class="btn btn-sm btn-primary">+ Buat tagihan</button>
      </form>
      @forelse($payments as $pay)
        <div class="rowline"><div style="min-width:0"><a href="{{ route('sim.pembayaran.show',$pay) }}"><b>{{ $pay->label }}</b></a> <span class="small">@rp($pay->amount)</span><div class="small mute trunc">{{ $pay->order_id }} · {{ $pay->created_at->translatedFormat('d M H:i') }}</div></div><span class="badge {{ $pay->badge_class }}">{{ $pay->status_text }}</span></div>
      @empty<p class="mute small">Belum ada tagihan. Tanda jadi dibuat otomatis bila pelanggan memilih "bayar tanda jadi" di website. Tagihan DP/pelunasan bisa dibuat di sini (maks. Rp 500.000.000 per tagihan).</p>@endforelse
    </div>
  </div>
</div>
@include('sim._tabs')
@endsection
