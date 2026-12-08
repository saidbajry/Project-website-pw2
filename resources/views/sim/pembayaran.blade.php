@extends('layouts.app')
@section('title', 'Pembayaran')
@section('sub', 'Tagihan servis dan pembelian mobil lewat Midtrans, termasuk pembayaran tunai.')
@section('content')
<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
  <div class="kpi dark"><span>Menunggu dibayar</span><b>@rp($menunggu)</b><small>{{ $counts['pending'] ?? 0 }} tagihan</small></div>
  <div class="kpi"><span>Lunas bulan ini</span><b>@rp($lunasBulanIni)</b><small>{{ $counts['paid'] ?? 0 }} tagihan lunas</small></div>
</div>
<div class="toolbar no-print">
  <div class="seg">
    <a href="{{ route('sim.pembayaran') }}" class="{{ $status ? '' : 'on' }}">Semua</a>
    @foreach(['pending'=>'Menunggu','paid'=>'Lunas','expired'=>'Kedaluwarsa','failed'=>'Gagal','cancelled'=>'Dibatalkan'] as $k=>$l)<a href="{{ route('sim.pembayaran',['status'=>$k]) }}" class="{{ $status===$k ? 'on' : '' }}">{{ $l }}<span class="n">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
  </div>
</div>
<div class="card compact"><div class="table-wrap"><table class="compact">
  <thead><tr><th>Tagihan</th><th>Pelanggan</th><th class="hide-md">Jumlah</th><th>Status</th><th></th></tr></thead><tbody>
  @forelse($payments as $p)<tr>
    <td><b>{{ $p->label }}</b><div class="small mute trunc" style="max-width:260px" title="{{ $p->description }}">{{ $p->order_id }} · {{ $p->created_at->translatedFormat('d M') }}</div></td>
    <td class="small">{{ $p->customerName() }}</td>
    <td class="small nowrap hide-md">@rp($p->amount)</td>
    <td><span class="badge {{ $p->badge_class }}">{{ $p->status_text }}</span></td>
    <td class="right"><div class="acts"><a class="btn btn-sm {{ $p->status==='pending' ? 'btn-primary' : '' }}" href="{{ route('sim.pembayaran.show',$p) }}">Buka</a></div></td></tr>
  @empty<tr><td colspan="5" class="mute">Belum ada tagihan. Tagihan servis dibuat otomatis saat work order selesai.</td></tr>@endforelse</tbody></table></div></div>
@endsection
