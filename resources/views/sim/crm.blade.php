@extends('layouts.app')
@section('title', 'CRM')
@section('sub', 'Prospek dari website. Ubah status langsung di tabel.')
@section('actions')<a class="btn btn-sm" href="{{ route('sim.template') }}">Template WhatsApp</a>@endsection
@section('content')
<div class="toolbar no-print">
  <div class="seg"><a href="{{ route('sim.crm') }}" class="on">Prospek</a><a href="{{ route('sim.pelanggan') }}">Pelanggan</a></div>
  <div class="seg">
    <a href="{{ route('sim.crm') }}" class="{{ request('status') ? '' : 'on' }}">Semua<span class="n">{{ $counts->sum() }}</span></a>
    @foreach(\App\Models\Prospect::STATUSES as $s)<a href="{{ route('sim.crm',['status'=>$s]) }}" class="{{ request('status')===$s ? 'on' : '' }}">{{ ucfirst($s) }}<span class="n">{{ $counts[$s] ?? 0 }}</span></a>@endforeach
  </div>
</div>
<div class="card compact"><div class="table-wrap"><table class="compact">
  <thead><tr><th>Calon pembeli</th><th>Unit</th><th class="hide-md">Simulasi</th><th>Status</th><th></th></tr></thead><tbody>
  @forelse($prospects as $p)
  <tr>
    <td><div class="person"><span class="avatar">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span><div style="min-width:0"><a href="{{ route('sim.crm.prospek',$p) }}"><b>{{ $p->name }}</b></a><div class="small mute trunc">{{ $p->phone }}</div></div></div></td>
    <td class="small"><div class="trunc" style="max-width:190px" title="{{ $p->vehicle?->title }}">{{ $p->vehicle?->title ?? '-' }}</div><div class="mute">{{ $p->created_at->diffForHumans() }}</div></td>
    <td class="small nowrap hide-md">{{ number_format($p->installment/1000000,1,',','.') }} jt/bln<div class="mute">DP {{ number_format($p->down_payment/1000000,0,',','.') }} jt · {{ $p->tenor }} bln</div></td>
    <td><form method="POST" action="{{ route('sim.crm.update',$p) }}">@csrf @method('PATCH')<select name="status" class="sel-sm" aria-label="Status prospek" onchange="this.form.submit()">@foreach(\App\Models\Prospect::STATUSES as $s)<option @selected($p->status===$s)>{{ $s }}</option>@endforeach</select></form></td>
    <td class="right"><div class="acts"><a class="btn btn-sm btn-primary" href="{{ route('sim.crm.prospek',$p) }}#wa">WA</a><a class="btn btn-sm" href="{{ route('sim.crm.prospek',$p) }}">Detail</a></div></td>
  </tr>
  @empty<tr><td colspan="5" class="mute">Belum ada prospek.</td></tr>@endforelse</tbody></table></div></div>
@endsection
