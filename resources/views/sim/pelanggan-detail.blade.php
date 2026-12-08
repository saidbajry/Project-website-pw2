@extends('layouts.app')
@section('title', $u->name)
@section('sub', 'Profil, kendaraan, riwayat servis, dan interaksi pelanggan.')
@section('actions')<a class="btn btn-sm" href="{{ route('sim.pelanggan') }}">← Daftar pelanggan</a>@endsection
@section('content')
@if(session('temp_password'))
@php
  $tp = session('temp_password');
  $pesan = "Halo {$u->name}, kata sandi sementara akun Mejeng Auto Anda: {$tp}\nMasuk di ".url('/masuk')." lalu Anda akan diminta membuat kata sandi baru. Jangan bagikan kata sandi ini kepada siapa pun.";
@endphp
<div class="card compact" id="tmp">
  <div class="card-h"><h2>Kata sandi sementara</h2><span class="small mute">Hanya tampil sekali. Pelanggan wajib menggantinya saat masuk.</span></div>
  <div class="actions" style="margin-bottom:10px"><span class="secret" id="tp">{{ $tp }}</span><button type="button" class="btn btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('tp').textContent).then(()=>{this.textContent='Tersalin'})">Salin</button></div>
  <form method="POST" action="{{ route('sim.crm.wa') }}">@csrf<input type="hidden" name="customer_id" value="{{ $u->id }}"><input type="hidden" name="sensitive" value="1">
    <div class="field"><label for="tp-msg">Pesan ke {{ $u->phone }}</label><textarea id="tp-msg" name="message" rows="3" required>{{ $pesan }}</textarea></div>
    <div class="actions"><button class="btn btn-sm btn-primary" name="mode" value="api">Kirim via WhatsApp API</button><a class="btn btn-sm" target="_blank" rel="noopener" href="https://wa.me/{{ \App\Services\WhatsAppService::normalize($u->phone) }}?text={{ rawurlencode($pesan) }}">Buka di WhatsApp</a></div>
  </form>
</div>
@endif
<div data-tabs="cust">
  <div class="card compact">
    <div class="person" style="gap:14px;flex-wrap:wrap">
      <span class="avatar lg">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
      <div style="flex:1;min-width:180px"><b style="font-size:1.05rem">{{ $u->name }}</b><div class="small mute">{{ $u->phone }} · {{ $u->email }} · sejak {{ $u->created_at->translatedFormat('d M Y') }}</div></div>
      <form method="POST" action="{{ route('sim.pelanggan.reset',$u) }}" class="acts" onsubmit="return confirm('Buat kata sandi sementara baru untuk {{ addslashes($u->name) }}? Kata sandi lama langsung tidak berlaku.')">@csrf<input type="password" name="admin_password" placeholder="Kata sandi Anda" required autocomplete="current-password" aria-label="Kata sandi admin untuk konfirmasi" style="min-height:32px;width:150px;font-size:.8rem;padding:.2rem .7rem;border-radius:999px"><button class="btn btn-sm">Reset password</button></form>
      <button type="button" class="btn btn-sm btn-primary" data-goto="wa">Kirim WhatsApp</button>
    </div>
    <div class="kv" style="margin-top:12px"><div><span>Kendaraan</span><b>{{ $garage->count() }}</b></div><div><span>Servis selesai</span><b>{{ $orders->count() }}</b></div><div><span>Prospek</span><b>{{ $prospects->count() }}</b></div><div><span>Interaksi</span><b>{{ $logs->count() }}</b></div></div>
  </div>
  <div class="seg no-print" role="tablist" style="margin-bottom:12px">
    <button type="button" data-tab="kendaraan">Kendaraan</button><button type="button" data-tab="servis">Servis</button><button type="button" data-tab="prospek">Prospek</button><button type="button" data-tab="interaksi">Interaksi<span class="n">{{ $logs->count() }}</span></button><button type="button" data-tab="wa">WhatsApp</button>
  </div>
  <div class="card compact" style="min-height:120px">
    <div data-panel="kendaraan">
      @forelse($garage as $g)@php($pr=$g->prediksi())<div class="rowline"><div><b>{{ $g->name }}</b> <span class="small mute">{{ $g->plate }}</span><div class="small mute">{{ number_format($g->current_km,0,',','.') }} km · servis berikutnya {{ $pr['tanggal']->translatedFormat('d M Y') }}</div></div><span class="badge b-{{ $pr['status'] }}">{{ $pr['status'] }}</span></div>
      @empty<p class="mute small">Belum ada kendaraan.</p>@endforelse
    </div>
    <div data-panel="servis">
      @forelse($orders as $o)<div class="rowline"><div><a href="{{ route('sim.wo.show',$o) }}"><b>{{ $o->code }}</b></a> <span class="small mute">{{ $o->vehicle->name }} · {{ $o->finished_at->translatedFormat('d M Y') }}</span></div><b>@rp($o->total)</b></div>
      @empty<p class="mute small">Belum ada servis selesai.</p>@endforelse
    </div>
    <div data-panel="prospek">
      @forelse($prospects as $p)<div class="rowline"><div><a href="{{ route('sim.crm.prospek',$p) }}"><b>{{ $p->vehicle?->title }}</b></a><div class="small mute">Cicilan @rp($p->installment)/bln</div></div><span class="badge b-{{ $p->status }}">{{ $p->status }}</span></div>
      @empty<p class="mute small">Belum ada minat pembelian.</p>@endforelse
    </div>
    <div data-panel="interaksi">
      <form method="POST" action="{{ route('sim.crm.interaksi') }}" class="inline-form" style="margin-bottom:10px">@csrf<input type="hidden" name="customer_id" value="{{ $u->id }}">
        <select name="type" class="sel-sm" aria-label="Jenis">@foreach(['telepon','whatsapp','kunjungan','survei','catatan'] as $t)<option>{{ $t }}</option>@endforeach</select>
        <input name="note" placeholder="Catatan interaksi" required style="min-height:36px"><button class="btn btn-sm btn-primary">Simpan</button></form>
      @forelse($logs as $l)<div class="rowline"><div style="min-width:0"><span class="badge">{{ $l->type }}</span> <span class="small">{{ \Illuminate\Support\Str::limit($l->note, 160) }}</span><div class="small mute">{{ $l->staff->name ?? 'sistem' }}</div></div><span class="small mute nowrap">{{ $l->created_at->translatedFormat('d M H:i') }}</span></div>
      @empty<p class="mute small">Belum ada interaksi tercatat.</p>@endforelse
    </div>
    <div data-panel="wa">@include('sim._wa', ['phone'=>$u->phone,'name'=>$u->name,'tpl'=>$tpl,'customerId'=>$u->id,'bare'=>true])</div>
  </div>
</div>
@include('sim._tabs')
@endsection
