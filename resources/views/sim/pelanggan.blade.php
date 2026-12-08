@extends('layouts.app')
@section('title', 'Pelanggan')
@section('sub', 'Pelanggan terdaftar di website beserta kendaraan dan aktivitasnya.')
@section('content')
<div class="toolbar no-print">
  <div class="seg"><a href="{{ route('sim.crm') }}">Prospek</a><a href="{{ route('sim.pelanggan') }}" class="on">Pelanggan<span class="n">{{ $users->count() }}</span></a></div>
  <form method="GET" action="{{ route('sim.pelanggan') }}" class="inline-form" role="search"><div class="searchbar" style="flex:1">@include('partials.icon',['n'=>'search'])<input name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau WhatsApp" aria-label="Cari pelanggan"></div></form>
</div>
<div class="card compact"><div class="table-wrap"><table class="compact">
  <thead><tr><th>Pelanggan</th><th>Kontak</th><th>Kendaraan</th><th class="hide-md">Booking</th><th class="hide-md">Prospek</th><th></th></tr></thead><tbody>
  @forelse($users as $u)<tr>
    <td><div class="person"><span class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span><div style="min-width:0"><a href="{{ route('sim.pelanggan.show',$u) }}"><b>{{ $u->name }}</b></a><div class="small mute">sejak {{ $u->created_at->translatedFormat('d M Y') }}</div></div></div></td>
    <td class="small">{{ $u->phone }}<div class="mute trunc" style="max-width:210px">{{ $u->email }}</div></td>
    <td>{{ $u->garage_count }}</td><td class="hide-md">{{ $u->bookings_count }}</td><td class="hide-md">{{ $u->prospects_count }}</td>
    <td class="right"><div class="acts"><a class="btn btn-sm" href="{{ route('sim.pelanggan.show',$u) }}">Detail</a></div></td></tr>
  @empty<tr><td colspan="6" class="mute">Tidak ada pelanggan.</td></tr>@endforelse</tbody></table></div></div>
@endsection
