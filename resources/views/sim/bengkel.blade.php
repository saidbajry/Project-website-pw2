@extends('layouts.app')
@section('title', 'Manajemen bengkel')
@section('sub', 'Antrean servis, booking masuk, dan work order.')
@section('content')
<div data-tabs="bengkel">
  <div class="seg no-print" role="tablist" style="margin-bottom:12px">
    <button type="button" data-tab="antrean">Antrean<span class="n">{{ $board['antri']->count() + $board['dikerjakan']->count() }}</span></button>
    <button type="button" data-tab="booking">Booking masuk<span class="n">{{ $bookings->count() }}</span></button>
    <button type="button" data-tab="wo">Work order<span class="n">{{ $orders->count() }}</span></button>
  </div>

  <div data-panel="antrean" class="card compact">
    <div class="board compact">
    @foreach(['antri'=>'Antrean','dikerjakan'=>'Dikerjakan','selesai'=>'Selesai hari ini'] as $k=>$label)
      <section class="bcol"><h3>{{ $label }} <span class="badge">{{ $board[$k]->count() }}</span></h3>
        <div class="bscroll">
        @forelse($board[$k] as $o)
        <div class="ticket sm">
          <div><b>#{{ $o->queue_no ?? '-' }} {{ $o->vehicle->plate }}</b><div class="small mute trunc">{{ $o->vehicle->name }} · {{ $o->mechanic->name ?? 'tanpa mekanik' }}</div></div>
          <div class="actions"><a class="btn btn-sm" href="{{ route('sim.wo.show',$o) }}">Buka</a>
            @if($o->status!=='diambil')<form method="POST" action="{{ route('sim.wo.maju',$o) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-primary">{{ ['antri'=>'Mulai','dikerjakan'=>'Selesai','selesai'=>'Diambil'][$o->status] }}</button></form>@endif</div>
        </div>
        @empty<p class="mute small">Kosong.</p>@endforelse
        </div>
      </section>
    @endforeach
    </div>
  </div>

  <div data-panel="booking" class="card compact"><div class="table-wrap"><table class="compact">
    <thead><tr><th>Pelanggan</th><th>Jadwal</th><th>Servis</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($bookings as $b)
    <tr><td><b>{{ $b->user->name }}</b><div class="small mute">{{ $b->vehicle->name }} · {{ $b->vehicle->plate }}</div></td>
      <td class="small nowrap">{{ $b->booking_date->translatedFormat('d M Y') }} · {{ $b->booking_time }}<div class="mute">{{ $b->branch->name }}</div></td>
      <td class="small">{{ $b->service_type }}@if($b->complaint)<div class="mute trunc" style="max-width:200px" title="{{ $b->complaint }}">{{ $b->complaint }}</div>@endif</td>
      <td><span class="badge b-{{ $b->status }}">{{ $b->status }}</span></td>
      <td class="right"><div class="acts">
        @if($b->status==='menunggu')<form method="POST" action="{{ route('sim.booking.konfirmasi',$b) }}">@csrf @method('PATCH')<button class="btn btn-sm">Konfirmasi</button></form>@endif
        @if($b->workOrder)<a class="btn btn-sm" href="{{ route('sim.wo.show',$b->workOrder) }}">Buka WO</a>
        @else<form method="POST" action="{{ route('sim.wo.buat',$b) }}">@csrf<button class="btn btn-sm btn-primary">Buat WO</button></form>@endif</div></td></tr>
    @empty<tr><td colspan="5" class="mute">Tidak ada booking menunggu.</td></tr>@endforelse</tbody></table></div></div>

  <div data-panel="wo" class="card compact"><div class="table-wrap"><table class="compact">
    <thead><tr><th>Kode</th><th>Kendaraan</th><th>Mekanik</th><th>Status</th><th class="right">Total</th></tr></thead><tbody>
    @forelse($orders as $o)<tr><td><a href="{{ route('sim.wo.show',$o) }}"><b>{{ $o->code }}</b></a></td><td class="small">{{ $o->vehicle->name }}<div class="mute">{{ $o->vehicle->plate }}</div></td><td class="small">{{ $o->mechanic->name ?? '-' }}</td><td><span class="badge b-{{ $o->status }}">{{ $o->status }}</span></td><td class="right small">@rp($o->total)</td></tr>
    @empty<tr><td colspan="5" class="mute">Belum ada work order.</td></tr>@endforelse</tbody></table></div></div>
</div>
@include('sim._tabs')
@endsection
