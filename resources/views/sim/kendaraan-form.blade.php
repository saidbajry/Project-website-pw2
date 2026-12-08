@extends('layouts.app')
@section('title', $v->exists ? 'Ubah kendaraan' : 'Tambah kendaraan')
@section('sub', $v->exists ? $v->title : 'Isi data unit, lalu unggah foto dari perangkat.')
@section('actions')<a class="btn btn-sm" href="{{ route('sim.cms') }}">← Kembali</a>@endsection
@section('content')
<form method="POST" action="{{ $v->exists ? route('sim.cms.kendaraan.simpan',$v) : route('sim.cms.kendaraan.simpan') }}" enctype="multipart/form-data">@csrf
<div class="split">
  <div class="card compact">
    <div class="fgrid">
      @foreach([['brand','Merek','text',1],['model','Model','text',1],['variant','Varian','text',0],['year','Tahun','number',1],['price','Harga (Rp)','number',1],['color','Warna utama','text',0],['colors','Varian warna (pisah koma)','text',0],['body_type','Tipe (SUV, MPV, ...)','text',1],['fuel','Bahan bakar','text',1],['mileage','Kilometer','number',0],['engine_cc','Mesin (cc)','number',0],['power_hp','Daya (hp)','number',0],['torque_nm','Torsi (Nm)','number',0],['seats','Penumpang','number',0],['fuel_consumption','Konsumsi (km/l)','number',0]] as [$n,$l,$t,$req])
        <div class="field"><label for="{{ $n }}">{{ $l }}</label><input id="{{ $n }}" type="{{ $t }}" name="{{ $n }}" value="{{ old($n, $v->$n) }}" {{ $req ? 'required' : '' }} {{ $n==='fuel_consumption' ? 'step=0.1' : '' }}></div>
      @endforeach
      <div class="field"><label for="drivetrain">Penggerak</label><select id="drivetrain" name="drivetrain"><option value="">—</option>@foreach(['FWD','RWD','AWD','4WD'] as $o)<option @selected(old('drivetrain',$v->drivetrain)===$o)>{{ $o }}</option>@endforeach</select></div>
      <div class="field"><label for="transmission">Transmisi</label><select id="transmission" name="transmission">@foreach(['Automatic','Manual'] as $o)<option @selected(old('transmission',$v->transmission)===$o)>{{ $o }}</option>@endforeach</select></div>
      <div class="field"><label for="kondisi">Kondisi</label><select id="kondisi" name="kondisi">@foreach(['baru','bekas'] as $o)<option @selected(old('kondisi',$v->kondisi)===$o)>{{ $o }}</option>@endforeach</select></div>
      <div class="field"><label for="status">Status</label><select id="status" name="status">@foreach(['tersedia','dipesan','terjual'] as $o)<option @selected(old('status',$v->status)===$o)>{{ $o }}</option>@endforeach</select></div>
      <div class="field full"><label for="description">Deskripsi</label><textarea id="description" name="description" rows="3">{{ old('description',$v->description) }}</textarea></div>
      <div class="field full"><label style="text-transform:none;letter-spacing:0;font:500 .88rem var(--font-b);color:var(--ink)"><input type="checkbox" name="featured" value="1" @checked(old('featured',$v->featured))> Tampilkan sebagai unggulan di beranda</label></div>
    </div>
  </div>
  <aside class="card compact" style="align-self:start">
    <label>Foto kendaraan</label>
    <div class="frame sm" id="vprev" style="margin-bottom:10px">@if($v->photo)<img src="{{ $v->photo }}" alt="Foto saat ini">@else<span>Pratinjau 4:3</span>@endif</div>
    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="vprev" aria-label="Pilih foto dari perangkat">
    <div class="small mute" style="margin:6px 0 10px">JPG/PNG/WEBP maks. 5 MB. Otomatis dipotong dari tengah ke 4:3 agar semua kartu seragam.</div>
    @error('image')<div class="err">{{ $message }}</div>@enderror
    @if($v->exists && $v->image)<label style="text-transform:none;letter-spacing:0;font:500 .85rem var(--font-b);color:var(--ink)"><input type="checkbox" name="remove_image" value="1"> Hapus foto ini</label>@endif
    <button class="btn btn-primary btn-block" style="margin-top:12px">Simpan kendaraan</button>
  </aside>
</div>
</form>
@endsection
