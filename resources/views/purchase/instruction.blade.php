@extends('layouts.public')
@section('title','Instruksi Pembayaran')
@section('content')
<section class="purchase-section"><div class="container"><div class="payment-layout"><div class="payment-card"><div class="payment-status-top"><span>Menunggu Pembayaran</span></div><h1>{{ strtoupper($order->payment->method) }}</h1><dl class="payment-details"><div><dt>Invoice</dt><dd>{{ $order->invoice_number }}</dd></div><div><dt>Gateway Order</dt><dd>{{ $order->gateway_order_id }}</dd></div><div><dt>Jumlah Bayar</dt><dd>{{ \App\Support\Format::rupiah($order->total) }}</dd></div></dl><a class="btn btn-outline-gold w-100" href="{{ route('purchase.status',$order) }}">Cek Status</a></div></div></div></section>
@endsection
