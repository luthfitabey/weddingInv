@extends('layouts.public')
@section('title','Instruksi Pembayaran')
@section('content')
<section class="purchase-section"><div class="container"><div class="payment-layout"><div class="payment-card"><div class="payment-status-top"><span>Menunggu Pembayaran</span></div><h1>{{ strtoupper($order->payment->method) }}</h1><dl class="payment-details"><div><dt>Invoice</dt><dd>{{ $order->invoice_number }}</dd></div><div><dt>Jumlah Bayar</dt><dd>{{ \App\Support\Format::rupiah($order->total) }}</dd></div></dl>
@if($errors->has('payment'))<div class="alert alert-warning">{{ $errors->first('payment') }}</div>@endif
@if($order->payment->snap_redirect_url)<a class="btn btn-gold w-100 mb-3" href="{{ $order->payment->snap_redirect_url }}">Lanjutkan Pembayaran Midtrans</a>@elseif($order->payment->method !== 'manual')<form method="POST" action="{{ route('purchase.midtrans.retry',$order) }}">@csrf<button class="btn btn-gold w-100 mb-3" type="submit">Buat Halaman Pembayaran</button></form>@endif
<a class="btn btn-outline-gold w-100" href="{{ route('purchase.status',$order) }}">Cek Status</a></div></div></div></section>
@endsection
