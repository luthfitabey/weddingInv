@extends('layouts.public')
@section('title','Pembayaran Manual')
@section('content')
<section class="purchase-section"><div class="container"><div class="payment-layout"><div class="payment-card"><h1>Unggah Bukti Pembayaran</h1><p>Invoice {{ $order->invoice_number }} · {{ \App\Support\Format::rupiah($order->total) }}</p><form method="POST" action="{{ route('purchase.manual.upload',$order) }}" enctype="multipart/form-data">@csrf<label class="form-label" for="proof">Bukti Pembayaran</label><input id="proof" name="proof" type="file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>@error('proof')<small class="text-danger">{{ $message }}</small>@enderror<button class="btn btn-gold w-100 mt-3">Unggah Bukti</button></form></div></div></div></section>
@endsection
