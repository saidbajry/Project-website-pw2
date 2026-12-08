@extends('layouts.app')
@section('title', 'Tagihan '.$payment->order_id)
@section('sub', $payment->label.' · '.$payment->customerName())
@section('actions')<a class="btn btn-sm" href="{{ route('sim.pembayaran') }}">← Pembayaran</a>@endsection
@section('content')
@include('sim._payment', ['payment' => $payment])
@if($payment->workOrder)<a class="small" href="{{ route('sim.wo.show',$payment->workOrder) }}">Buka work order {{ $payment->workOrder->code }} →</a>@endif
@if($payment->prospect)<a class="small" href="{{ route('sim.crm.prospek',$payment->prospect) }}">Buka prospek {{ $payment->prospect->name }} →</a>@endif
@endsection
