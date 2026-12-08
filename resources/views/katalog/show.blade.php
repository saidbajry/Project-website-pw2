@extends('layouts.public')
@section('title', $v->title.' — Mejeng Auto')
@section('content')
@php($specs = array_filter([
  'Mesin' => $v->engine_cc ? number_format($v->engine_cc,0,',','.').' cc' : null,
  'Daya maks.' => $v->power_hp ? $v->power_hp.' hp' : null,
  'Torsi maks.' => $v->torque_nm ? $v->torque_nm.' Nm' : null,
  'Transmisi' => $v->transmission, 'Penggerak' => $v->drivetrain,
  'Kapasitas' => $v->seats ? $v->seats.' penumpang' : null,
  'Bahan bakar' => $v->fuel, 'Konsumsi BBM' => $v->fuel_consumption ? $v->fuel_consumption.' km/l' : null,
  'Tipe bodi' => $v->body_type, 'Tahun' => $v->year, 'Kondisi' => ucfirst($v->kondisi),
  'Kilometer' => number_format($v->mileage,0,',','.').' km',
]))
<div class="detail">
  <div>
    <div class="pic">@if($v->photo)<img src="{{ $v->photo }}" alt="{{ $v->title }}">@else @include('partials.car') @endif</div>
    <div class="card" style="margin-top:14px"><h3>Varian warna</h3>
      <div class="swatches">@foreach($v->color_list as $c)<span class="sw"><i style="background:{{ \App\Models\Vehicle::colorHex($c) }}"></i>{{ $c }}</span>@endforeach</div></div>
    <div class="card"><h3>Spesifikasi teknis</h3>
      <div class="specs" style="margin-bottom:0">@foreach($specs as $k=>$val)<div><span>{{ $k }}</span>{{ $val }}</div>@endforeach</div></div>
    <div class="card"><h3>Deskripsi</h3><p>{{ $v->description }}</p></div>
  </div>
  <aside>
    <div class="card simbox">
      <h1>{{ $v->title }}</h1>
      <span class="small mute">Estimasi harga</span><br><b style="font-size:1.45rem">@rp($v->price)</b>
      <h3 style="margin-top:14px">Simulasi kredit</h3>
      <form method="POST" action="{{ route('kendaraan.minat', $v) }}">@csrf
        <div class="field"><label>Metode pembelian</label>
          <div class="seg" style="display:flex"><label class="seg-opt"><input type="radio" name="metode" value="kredit" {{ old('metode','kredit')==='kredit' ? 'checked' : '' }}> Kredit</label><label class="seg-opt"><input type="radio" name="metode" value="tunai" {{ old('metode')==='tunai' ? 'checked' : '' }}> Beli tunai</label></div></div>
        <div id="kredit-box">
        <div class="field"><label for="dp">Uang muka / DP (Rp)</label><input id="dp" type="number" name="down_payment" data-price="{{ $v->price }}" min="0" max="{{ $v->price }}" step="1000" value="{{ old('down_payment', (int)($v->price*0.25)) }}" required>
          <div class="chips dark" style="margin-top:8px">@foreach([10,20,30,40] as $pct)<button type="button" class="chip" data-dp="{{ $pct }}">DP {{ $pct }}%</button>@endforeach</div>
          <div class="small mute" id="dpinfo" style="margin-top:6px"></div></div>
        <div class="field"><label for="tenor">Tenor</label><select id="tenor" name="tenor">@foreach(config('mejeng.tenors') as $t)<option value="{{ $t }}" @selected(old('tenor',36)==$t)>{{ $t }} bulan</option>@endforeach</select></div>
        <div class="out">Estimasi angsuran<br><b id="cicilan">-</b><span class="small"> /bulan</span></div>
        <p class="small mute">Bunga flat {{ config('mejeng.kredit_rate')*100 }}% per tahun. Angka final menyesuaikan perusahaan pembiayaan.</p>
        </div>
        <hr style="border:0;border-top:1px solid var(--line);margin:12px 0">
        <h3>Minati unit ini</h3>
        <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required></div>
        <div class="field"><label for="phone">WhatsApp</label><input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone ?? '') }}" inputmode="tel" placeholder="0812xxxxxxxx" required></div>
        <div class="field"><label for="email">Email (opsional)</label><input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}"></div>
        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
        @if ($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <button class="btn btn-block" @disabled($v->status!=='tersedia')>Hubungi saya</button>
        <button class="btn btn-primary btn-block" name="bayar" value="1" style="margin-top:8px" @disabled($v->status!=='tersedia')>Pesan &amp; bayar tanda jadi @rp($fee)</button>
        <p class="small mute" style="margin:8px 0 0">Tanda jadi menahan unit untuk Anda dan dibayar aman lewat Midtrans (QRIS, transfer bank, kartu, e-wallet). Sisa pembayaran diselesaikan bersama sales (tunai) atau perusahaan pembiayaan (kredit).</p>
      </form>
    </div>
  </aside>
</div>
@if ($similar->count())
<div class="sec-h"><h2>Unit serupa</h2></div>
<div class="grid-cars">@foreach($similar as $s)
  <a class="car" href="{{ route('kendaraan',$s) }}"><div class="pic">@if($s->photo)<img src="{{ $s->photo }}" alt="{{ $s->title }}" loading="lazy">@else @include('partials.car') @endif</div><div class="body"><b>{{ $s->brand }} {{ $s->model }}</b><span class="price">@rp($s->price)</span></div></a>
@endforeach</div>
@endif
<script>
(function(){
  var price={{ $v->price }},rate={{ config('mejeng.kredit_rate') }},dp=document.getElementById('dp'),t=document.getElementById('tenor'),o=document.getElementById('cicilan'),inf=document.getElementById('dpinfo');
  function idr(n){return 'Rp '+Math.round(n).toLocaleString('id-ID');}
  function hit(){var d=Math.min(Math.max(+dp.value||0,0),price),n=+t.value;o.textContent=idr((price-d)*(1+rate*n/12)/n);inf.textContent='DP '+(d/price*100).toFixed(1).replace('.',',')+'% dari harga · pokok pinjaman '+idr(price-d);}
  dp.addEventListener('input',hit);t.addEventListener('change',hit);
  document.querySelectorAll('[data-dp]').forEach(function(b){b.addEventListener('click',function(){dp.value=Math.round(price*(+b.dataset.dp)/100/1000)*1000;hit();});});
  var box=document.getElementById('kredit-box'),tn=document.getElementById('tenor');
  function toggle(){var tunai=document.querySelector('[name=metode]:checked').value==='tunai';box.hidden=tunai;dp.disabled=tunai;tn.disabled=tunai;}
  document.querySelectorAll('[name=metode]').forEach(function(r){r.addEventListener('change',toggle);});
  toggle();
  hit();
})();
</script>
@endsection
