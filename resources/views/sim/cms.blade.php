@extends('layouts.app')
@section('title', 'Manajemen CMS')
@section('sub', 'Katalog kendaraan, banner, promo, dan berita di website.')
@section('actions')<a class="btn btn-sm btn-primary" href="{{ route('sim.cms.kendaraan.baru') }}">+ Kendaraan</a>@endsection
@section('content')
<div data-tabs="cms">
  <div class="toolbar no-print">
    <div class="seg" role="tablist">
      <button type="button" data-tab="kendaraan">Kendaraan<span class="n">{{ $vehicles->count() }}</span></button>
      <button type="button" data-tab="konten">Banner &amp; berita<span class="n">{{ $posts->count() }}</span></button>
      <button type="button" data-tab="baru">Konten baru</button>
    </div>
  </div>

  <div data-panel="kendaraan" class="card compact">
    <div class="toolbar">
      <form method="GET" action="{{ route('sim.cms') }}" class="inline-form" role="search" style="flex:1 1 280px"><div class="searchbar" style="flex:1">@include('partials.icon',['n'=>'search'])<input name="q" value="{{ request('q') }}" placeholder="Cari merek atau model" aria-label="Cari kendaraan" data-suggest="{{ route('suggest.katalog',['mode'=>'fill']) }}" data-submit></div></form>
    </div>
    <div class="table-wrap"><table class="compact">
      <thead><tr><th>Unit</th><th>Harga</th><th>Status</th><th></th></tr></thead><tbody>
      @forelse($vehicles as $v)<tr>
        <td><div class="person"><div class="pic thumb sm">@if($v->photo)<img src="{{ $v->photo }}" alt="" loading="lazy">@else @include('partials.car') @endif</div><div style="min-width:0"><b class="trunc" style="display:block;max-width:230px">{{ $v->title }}</b><div class="small mute">{{ $v->year }} · {{ $v->body_type }} · {{ $v->kondisi }}@if($v->featured) · unggulan @endif</div></div></div></td>
        <td><form method="POST" action="{{ route('sim.cms.kendaraan.harga',$v) }}" class="acts" style="justify-content:flex-start">@csrf @method('PATCH')<input class="price-in" type="number" name="price" value="{{ $v->price }}" min="0" step="1000" aria-label="Harga {{ $v->title }}"><button class="btn btn-sm">Simpan</button></form></td>
        <td><span class="badge {{ $v->status==='tersedia' ? 'b-ok' : ($v->status==='dipesan' ? 'b-warn' : 'b-bad') }}">{{ $v->status }}</span></td>
        <td class="right"><div class="acts"><a class="btn btn-sm" href="{{ route('sim.cms.kendaraan.ubah',$v) }}">Ubah</a>
          <form method="POST" action="{{ route('sim.cms.kendaraan.hapus',$v) }}" onsubmit="return confirm('Hapus unit ini dari katalog?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Hapus</button></form></div></td></tr>
      @empty<tr><td colspan="4" class="mute">Tidak ada kendaraan yang cocok.</td></tr>@endforelse</tbody></table></div>
  </div>

  <div data-panel="konten" class="card compact"><div class="table-wrap"><table class="compact">
    <thead><tr><th>Konten</th><th>Jenis</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($posts as $p)<tr>
      <td><div class="person">@if($p->photo)<div class="banner-img" style="width:72px;flex:none"><img src="{{ $p->photo }}" alt="" loading="lazy"></div>@endif<div style="min-width:0"><b class="trunc" style="display:block;max-width:300px">{{ $p->title }}</b><div class="small mute trunc" style="max-width:300px">{{ $p->body }}</div></div></div></td>
      <td><span class="badge">{{ $p->type }}</span></td>
      <td><span class="badge {{ $p->is_published ? 'b-ok' : 'b-warn' }}">{{ $p->is_published ? 'tayang' : 'disembunyikan' }}</span></td>
      <td class="right"><div class="acts"><form method="POST" action="{{ route('sim.cms.post.toggle',$p) }}">@csrf @method('PATCH')<button class="btn btn-sm">{{ $p->is_published ? 'Sembunyikan' : 'Tayangkan' }}</button></form>
        <form method="POST" action="{{ route('sim.cms.post.hapus',$p) }}" onsubmit="return confirm('Hapus konten ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Hapus</button></form></div></td></tr>
    @empty<tr><td colspan="4" class="mute">Belum ada konten.</td></tr>@endforelse</tbody></table></div></div>

  <div data-panel="baru" class="card compact">
    <form method="POST" action="{{ route('sim.cms.post.simpan') }}" enctype="multipart/form-data">@csrf
      <div class="fgrid">
        <div class="field full"><label for="ptitle">Judul</label><input id="ptitle" name="title" required></div>
        <div class="field"><label for="ptype">Jenis</label><select id="ptype" name="type"><option>banner</option><option>promo</option><option>berita</option></select></div>
        <div class="field"><label for="pimg">Foto (opsional)</label><input id="pimg" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="pprev"></div>
        <div class="field full"><label for="pbody">Isi singkat</label><textarea id="pbody" name="body" rows="3"></textarea></div>
        <div class="full"><div class="banner-img" id="pprev" style="max-width:300px;display:flex;align-items:center;justify-content:center;min-height:60px;color:var(--mute);font-size:.8rem"><span>Pratinjau foto</span></div>
          <div class="small mute" style="margin-top:4px">JPG/PNG/WEBP maks. 5 MB. Foto ditampilkan utuh, tidak dipotong.</div>@error('image')<div class="err">{{ $message }}</div>@enderror</div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:12px">Terbitkan</button>
    </form>
  </div>
</div>
@include('sim._tabs')
@endsection
