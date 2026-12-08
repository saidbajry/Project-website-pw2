@extends('layouts.app')
@section('title', 'Laporan')
@section('sub', $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y').' · '.$days.' hari')
@section('actions')
<a class="btn btn-sm" href="{{ route('eksekutif.export', ['dari'=>$from->toDateString(),'sampai'=>$to->toDateString()]) }}">Ekspor CSV</a>
<button type="button" class="btn btn-sm btn-primary" onclick="window.print()">Cetak / PDF</button>
@endsection
@section('content')
@php
  $presets = [
    'Bulan ini' => [now()->startOfMonth(), now()],
    '30 hari' => [now()->subDays(29), now()],
    'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
    'Tahun ini' => [now()->startOfYear(), now()],
  ];
  $total = $penjualan + $bengkel;
  $pctJual = $total > 0 ? round($penjualan / $total * 100) : 0;
  $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
  $jt = fn ($n) => $n >= 1000000000 ? number_format($n / 1000000000, 2, ',', '.') . ' M' : number_format($n / 1000000, 1, ',', '.') . ' jt';
@endphp
<div class="toolbar no-print">
  <div class="seg">
    @foreach($presets as $label => [$a, $b])
      <a href="{{ route('eksekutif.laporan', ['dari'=>$a->toDateString(),'sampai'=>$b->toDateString()]) }}" class="{{ $from->toDateString()===$a->toDateString() && $to->toDateString()===$b->toDateString() ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
  </div>
  <form method="GET" class="acts wrap" style="justify-content:flex-start">
    <input type="date" name="dari" value="{{ $from->toDateString() }}" class="mini-date" aria-label="Dari tanggal">
    <span class="mute small">s/d</span>
    <input type="date" name="sampai" value="{{ $to->toDateString() }}" class="mini-date" aria-label="Sampai tanggal">
    <button class="btn btn-sm">Terapkan</button>
  </form>
</div>

<div class="kpis">
  <div class="kpi dark"><span>Total pendapatan</span><b title="{{ $rp($total) }}">{{ $jt($total) }}</b></div>
  <div class="kpi"><span>Penjualan unit</span><b title="{{ $rp($penjualan) }}">{{ $jt($penjualan) }}</b><small>{{ $deals->count() }} unit</small></div>
  <div class="kpi"><span>Bengkel</span><b title="{{ $rp($bengkel) }}">{{ $jt($bengkel) }}</b><small>{{ $orders->count() }} work order</small></div>
  <div class="kpi"><span>Retensi pelanggan</span><b>{{ $retensi['rasio'] !== null ? $retensi['rasio'].'%' : '–' }}</b><small>{{ $retensi['kembali'] }} dari {{ $retensi['sebelumnya'] }}</small></div>
  <div class="kpi"><span>Pelanggan berulang</span><b>{{ $retensi['repeat'] !== null ? $retensi['repeat'].'%' : '–' }}</b><small>{{ $retensi['aktif'] }} pelanggan servis</small></div>
  <div class="kpi"><span>Perputaran stok</span><b>{{ $perputaran !== null ? $perputaran.'x' : '–' }}</b><small>suku cadang</small></div>
</div>

<div data-tabs="lap">
  <div class="seg no-print" role="tablist" style="margin-bottom:12px">
    <button type="button" data-tab="ringkasan">Ringkasan</button>
    <button type="button" data-tab="penjualan">Penjualan<span class="n">{{ $deals->count() }}</span></button>
    <button type="button" data-tab="wo">Work order<span class="n">{{ $orders->count() }}</span></button>
    <button type="button" data-tab="stok">Inventaris</button>
  </div>

  <div data-panel="ringkasan" class="g2">
    <div class="card compact"><h2>Komposisi pendapatan</h2>
      <div class="bar" style="height:10px;margin:10px 0 8px"><i style="width:{{ $pctJual }}%"></i></div>
      <div class="rowline"><span>Penjualan unit</span><b>{{ $pctJual }}% · {{ $rp($penjualan) }}</b></div>
      <div class="rowline"><span>Bengkel</span><b>{{ 100 - $pctJual }}% · {{ $rp($bengkel) }}</b></div>
      <h2 style="margin-top:16px">Funnel prospek</h2>
      @php($tot = max($funnel->sum(), 1))
      @foreach(\App\Models\Prospect::STATUSES as $st)
        <div class="rowline"><span style="min-width:90px">{{ ucfirst($st) }}</span><div class="bar" style="flex:1"><i style="width:{{ round(($funnel[$st] ?? 0) / $tot * 100) }}%"></i></div><b style="min-width:24px;text-align:right">{{ $funnel[$st] ?? 0 }}</b></div>
      @endforeach
    </div>
    <div class="card compact"><h2>Cara membaca angka</h2>
      <div class="rowline"><span>Rasio retensi</span><span class="small mute" style="text-align:right;max-width:60%">Pelanggan servis periode sebelumnya yang kembali di periode ini.</span></div>
      <div class="rowline"><span>Pelanggan berulang</span><span class="small mute" style="text-align:right;max-width:60%">Pelanggan periode ini yang pernah servis sebelum periode.</span></div>
      <div class="rowline"><span>Perputaran stok</span><span class="small mute" style="text-align:right;max-width:60%">Jumlah keluar ÷ rata-rata stok. Makin tinggi, stok makin cepat laku.</span></div>
      <div class="rowline"><span>Hari stok</span><span class="small mute" style="text-align:right;max-width:60%">Perkiraan lama stok bertahan dengan pemakaian saat ini.</span></div>
    </div>
  </div>

  <div data-panel="penjualan" class="card compact"><div class="table-wrap"><table class="compact">
    <thead><tr><th>Pembeli</th><th>Unit</th><th class="right">Harga</th></tr></thead><tbody>
    @forelse($deals as $d)<tr><td>{{ $d->name }}</td><td class="small">{{ $d->vehicle?->title }}</td><td class="right nowrap">{{ $rp($d->vehicle?->price ?? 0) }}</td></tr>
    @empty<tr><td colspan="3" class="mute">Tidak ada penjualan pada periode ini.</td></tr>@endforelse</tbody></table></div></div>

  <div data-panel="wo" class="card compact"><div class="table-wrap"><table class="compact">
    <thead><tr><th>Kode</th><th>Kendaraan</th><th class="hide-md">Mekanik</th><th>Selesai</th><th class="right">Total</th></tr></thead><tbody>
    @forelse($orders as $o)<tr><td class="nowrap"><b>{{ $o->code }}</b></td><td class="small">{{ $o->vehicle->name }}</td><td class="small hide-md">{{ $o->mechanic->name ?? '-' }}</td><td class="small nowrap">{{ $o->finished_at->translatedFormat('d M Y') }}</td><td class="right nowrap">{{ $rp($o->total) }}</td></tr>
    @empty<tr><td colspan="5" class="mute">Tidak ada work order pada periode ini.</td></tr>@endforelse</tbody></table></div></div>

  <div data-panel="stok" class="card compact"><div class="table-wrap"><table class="compact">
    <thead><tr><th>Item</th><th class="hide-md">Awal</th><th>Masuk</th><th>Keluar</th><th>Akhir</th><th>Putaran</th><th class="hide-md">Hari stok</th></tr></thead><tbody>
    @foreach($inv as $x)<tr><td>{{ $x['part']->name }}</td><td class="hide-md">{{ $x['awal'] }}</td><td>{{ $x['masuk'] }}</td><td>{{ $x['keluar'] }}</td><td><span class="badge {{ $x['part']->isLow() ? 'b-bad' : 'b-ok' }}">{{ $x['akhir'] }}</span></td><td>{{ $x['turnover'] !== null ? $x['turnover'].'x' : '–' }}</td><td class="hide-md">{{ $x['hari_stok'] ?? '–' }}</td></tr>@endforeach</tbody></table></div></div>
</div>
@include('sim._tabs')
@endsection
