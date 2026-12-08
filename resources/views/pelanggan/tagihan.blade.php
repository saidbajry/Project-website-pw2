@extends('layouts.app')
@section('title', 'Tagihan')
@section('sub', 'Pembayaran servis dan pembelian mobil Anda.')
@section('content')
<div class="card compact"><div class="table-wrap"><table class="compact">
  <thead><tr><th>Tagihan</th><th>Jumlah</th><th>Status</th><th></th></tr></thead><tbody>
  @forelse($payments as $p)<tr>
    <td><b>{{ $p->label }}</b><div class="small mute trunc" style="max-width:320px" title="{{ $p->description }}">{{ $p->description }}</div></td>
    <td class="nowrap">@rp($p->amount)</td>
    <td><span class="badge {{ $p->badge_class }}">{{ $p->status_text }}</span>@if($p->paid_at)<div class="small mute">{{ $p->paid_at->translatedFormat('d M Y') }}</div>@endif</td>
    <td class="right"><div class="acts"><a class="btn btn-sm {{ $p->status==='pending' ? 'btn-primary' : '' }}" href="{{ $p->url }}">{{ $p->status==='pending' ? 'Bayar' : 'Lihat' }}</a></div></td></tr>
  @empty<tr><td colspan="4" class="mute">Belum ada tagihan.</td></tr>@endforelse</tbody></table></div></div>
@endsection
