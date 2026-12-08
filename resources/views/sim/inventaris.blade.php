@extends('layouts.app')
@section('title', 'Inventaris')
@section('sub', 'Stok suku cadang, purchase order, dan mutasi keluar-masuk.')
@section('content')
@php($menipis = $parts->filter(fn ($p) => $p->isLow())->count())
<div data-tabs="inv">
  <div class="toolbar no-print">
    <div class="seg" role="tablist">
      <button type="button" data-tab="stok">Stok<span class="n">{{ $parts->count() }}</span></button>
      <button type="button" data-tab="po">Purchase order<span class="n">{{ $pos->whereIn('status',['draf','dikirim'])->count() }}</span></button>
      <button type="button" data-tab="mutasi">Mutasi</button>
      <button type="button" data-tab="baru">{{ $edit ? 'Ubah item' : '+ Item' }}</button>
    </div>
    @if($menipis)<span class="badge b-bad">{{ $menipis }} item stok menipis</span>@endif
  </div>

  <div data-panel="stok" class="card compact">
    <div class="toolbar">
      <form method="GET" action="{{ route('sim.inventaris') }}" class="inline-form" role="search" style="flex:1 1 280px"><div class="searchbar" style="flex:1">@include('partials.icon',['n'=>'search'])<input name="q" value="{{ request('q') }}" placeholder="Cari nama atau SKU" aria-label="Cari suku cadang" data-suggest="{{ route('sim.suggest.suku') }}" data-submit></div></form>
    </div>
    <div class="table-wrap"><table class="compact">
      <thead><tr><th>Item</th><th>Stok</th><th class="hide-md">Harga</th><th>Tambah stok</th><th></th></tr></thead><tbody>
      @forelse($parts as $p)<tr>
        <td><b>{{ $p->name }}</b><div class="small mute">{{ $p->sku }}@if($p->supplier) · {{ $p->supplier }}@endif</div></td>
        <td class="nowrap"><span class="badge {{ $p->isLow() ? 'b-bad' : 'b-ok' }}">{{ $p->stock }}</span> <span class="small mute">min {{ $p->min_stock }}</span></td>
        <td class="small nowrap hide-md">@rp($p->unit_price)</td>
        <td><form method="POST" action="{{ route('sim.inventaris.restok',$p) }}" class="acts" style="justify-content:flex-start">@csrf @method('PATCH')<input type="number" name="qty" min="1" max="100000" value="10" class="mini-num" aria-label="Jumlah"><button class="btn btn-sm">+ Stok</button></form></td>
        <td class="right"><div class="acts"><a class="btn btn-sm" href="{{ route('sim.inventaris',['edit'=>$p->id]) }}#baru">Ubah</a>
          <form method="POST" action="{{ route('sim.inventaris.hapus',$p) }}" onsubmit="return confirm('Hapus item &quot;{{ addslashes($p->name) }}&quot;? Tindakan ini tidak bisa dibatalkan.')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Hapus</button></form></div></td></tr>
      @empty<tr><td colspan="5" class="mute">Tidak ada suku cadang yang cocok.</td></tr>@endforelse</tbody></table></div>
  </div>

  <div data-panel="po" class="card compact">
    <form method="POST" action="{{ route('sim.po.simpan') }}" class="acts wrap" style="margin-bottom:12px;justify-content:flex-start">@csrf
      <select name="part_id" class="sel-sm" aria-label="Item" required style="min-width:200px">@foreach($allParts as $p)<option value="{{ $p->id }}">{{ $p->name }} (stok {{ $p->stock }})</option>@endforeach</select>
      <input type="number" name="qty" min="1" max="100000" value="10" class="mini-num" aria-label="Jumlah" required>
      <input name="note" maxlength="200" placeholder="Catatan (opsional)" style="min-height:32px;font-size:.82rem;max-width:220px;border-radius:999px;padding:.2rem .8rem">
      <button class="btn btn-sm btn-primary">+ Buat PO</button>
    </form>
    <div class="table-wrap"><table class="compact">
    <thead><tr><th>No. PO</th><th>Item</th><th>Qty</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($pos as $po)<tr>
      <td class="nowrap"><a href="{{ route('sim.po.show',$po) }}"><b>{{ $po->po_number }}</b></a><div class="small mute">{{ $po->created_at->translatedFormat('d M Y') }}</div></td>
      <td><b>{{ $po->part->name }}</b><div class="small mute">{{ $po->part->supplier }}</div></td>
      <td>{{ $po->qty }}</td><td><span class="badge b-{{ $po->status }}">{{ $po->status }}</span></td>
      <td class="right"><div class="acts">
        <a class="btn btn-sm {{ $po->status==='draf' ? 'btn-primary' : '' }}" href="{{ route('sim.po.show',$po) }}">{{ $po->status==='draf' ? 'Periksa & kirim' : 'Buka' }}</a>
        @if($po->status==='dikirim')<form method="POST" action="{{ route('sim.po.aksi',[$po,'terima']) }}" onsubmit="return confirm('Konfirmasi barang sudah diterima? Stok akan bertambah {{ $po->qty }}.')">@csrf @method('PATCH')<button class="btn btn-sm btn-primary">Diterima</button></form>@endif
        @if($po->status==='draf')<form method="POST" action="{{ route('sim.po.aksi',[$po,'hapus']) }}" onsubmit="return confirm('Hapus draf PO ini?')">@csrf @method('PATCH')<button class="btn btn-sm btn-danger">Hapus</button></form>@endif</div></td></tr>
    @empty<tr><td colspan="5" class="mute">Belum ada purchase order. Draf dibuat otomatis saat stok menyentuh batas minimum, atau buat sendiri di atas.</td></tr>@endforelse</tbody></table></div>
  </div>

  <div data-panel="mutasi" class="card compact"><div class="table-wrap"><table class="compact">
    <thead><tr><th>Waktu</th><th>Item</th><th>Jenis</th><th class="right">Qty</th><th class="hide-md">Catatan</th></tr></thead><tbody>
    @forelse($moves as $m)<tr><td class="small nowrap">{{ $m->created_at->translatedFormat('d M H:i') }}</td><td>{{ $m->part->name }}</td>
      <td><span class="badge {{ $m->type==='keluar' ? 'b-warn' : ($m->type==='koreksi' ? '' : 'b-ok') }}">{{ $m->type }}</span></td>
      <td class="right nowrap">@if($m->type==='keluar')−{{ abs($m->qty) }}@else{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}@endif</td><td class="small hide-md">{{ $m->note }}@if($m->user) <span class="mute">· {{ $m->user->name }}</span>@endif</td></tr>
    @empty<tr><td colspan="5" class="mute">Belum ada mutasi stok.</td></tr>@endforelse</tbody></table></div></div>

  <div data-panel="baru" class="card compact">
    @if($edit)
    <div class="card-h"><h2>Ubah item</h2><a class="btn btn-sm" href="{{ route('sim.inventaris') }}">Batal</a></div>
    <form method="POST" action="{{ route('sim.inventaris.ubah',$edit) }}">@csrf @method('PUT')
      <div class="fgrid">
        <div class="field"><label for="sku">SKU</label><input id="sku" name="sku" value="{{ old('sku',$edit->sku) }}" required></div>
        <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name',$edit->name) }}" required></div>
        <div class="field"><label for="min_stock">Stok minimum</label><input id="min_stock" type="number" name="min_stock" value="{{ old('min_stock',$edit->min_stock) }}" required></div>
        <div class="field"><label for="unit_price">Harga satuan</label><input id="unit_price" type="number" name="unit_price" value="{{ old('unit_price',$edit->unit_price) }}" required></div>
        <div class="field"><label for="supplier">Supplier</label><input id="supplier" name="supplier" value="{{ old('supplier',$edit->supplier) }}"></div>
        <div class="field"><label for="supplier_phone">WhatsApp supplier</label><input id="supplier_phone" name="supplier_phone" inputmode="tel" placeholder="0812xxxxxxxx" value="{{ old('supplier_phone',$edit->supplier_phone) }}"></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:12px">Simpan perubahan</button>
    </form>
    <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">
    <h3>Koreksi stok <span class="small mute" style="font-weight:400">· stok saat ini {{ $edit->stock }}</span></h3>
    <p class="small mute">Untuk memperbaiki salah input. Isi selisih (contoh <code>-5</code> mengurangi, <code>+3</code> menambah) dan alasannya. Tercatat di mutasi.</p>
    <form method="POST" action="{{ route('sim.inventaris.koreksi',$edit) }}" class="acts wrap" style="justify-content:flex-start;align-items:flex-start">@csrf @method('PATCH')
      <input type="number" name="qty" class="mini-num" placeholder="-5" required aria-label="Selisih stok">
      <input name="note" maxlength="150" placeholder="Alasan koreksi" required style="min-height:32px;font-size:.82rem;max-width:280px;border-radius:999px;padding:.2rem .8rem">
      <button class="btn btn-sm">Koreksi</button>
    </form>
    @else
    <form method="POST" action="{{ route('sim.inventaris.simpan') }}">@csrf
      <div class="fgrid">
        <div class="field"><label for="sku">SKU</label><input id="sku" name="sku" required></div>
        <div class="field"><label for="name">Nama</label><input id="name" name="name" required></div>
        <div class="field"><label for="stock">Stok awal</label><input id="stock" type="number" name="stock" value="0" required></div>
        <div class="field"><label for="min_stock">Stok minimum</label><input id="min_stock" type="number" name="min_stock" value="5" required></div>
        <div class="field"><label for="unit_price">Harga satuan</label><input id="unit_price" type="number" name="unit_price" value="0" required></div>
        <div class="field"><label for="supplier">Supplier</label><input id="supplier" name="supplier"></div>
        <div class="field"><label for="supplier_phone">WhatsApp supplier</label><input id="supplier_phone" name="supplier_phone" inputmode="tel" placeholder="0812xxxxxxxx"></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:12px">Simpan item</button>
    </form>
    @endif
  </div>
</div>
@include('sim._tabs')
@endsection
