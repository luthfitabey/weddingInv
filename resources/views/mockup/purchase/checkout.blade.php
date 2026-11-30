@extends('layouts.public')
@section('title', 'Checkout')
@section('content')
<section class="purchase-section"><div class="container">
<x-page-header eyebrow="Checkout" title="Selesaikan Pembelian" />
<div class="checkout-layout"><div class="checkout-main">
<form class="checkout-card"><h2>Metode Pembayaran</h2>@foreach([['bi-qr-code','QRIS','Pindai QR dari aplikasi pembayaran'],['bi-bank','Virtual Account','BCA, Mandiri, BNI, dan BRI'],['bi-wallet2','E-Wallet','GoPay, OVO, Dana, dan ShopeePay'],['bi-bank2','Transfer Manual','Transfer ke rekening tujuan']] as $index => $method)<label class="payment-option {{ $index === 0 ? 'active' : '' }}"><input type="radio" name="payment" {{ $index === 0 ? 'checked' : '' }}><i class="bi {{ $method[0] }}"></i><span><strong>{{ $method[1] }}</strong><small>{{ $method[2] }}</small></span><i class="bi bi-check-circle-fill ms-auto"></i></label>@endforeach</form>
<form class="checkout-card"><h2>Voucher</h2><div class="voucher-row"><input class="form-control" placeholder="Masukkan kode voucher"><button class="btn btn-outline-gold" type="button" data-mockup-action>Pakai</button></div></form>
</div><aside class="order-summary"><h2>Ringkasan Pesanan</h2><div class="order-template"><div class="order-thumb">A&amp;K</div><div><strong>Signature</strong><small>Classic Luxury</small></div></div><dl><div><dt>Subtotal</dt><dd>Rp 249.000</dd></div><div><dt>Diskon</dt><dd>- Rp 0</dd></div><div class="order-total"><dt>Total</dt><dd>Rp 249.000</dd></div></dl><a class="btn btn-gold w-100" href="{{ route('mockup.payment.instruction') }}">Bayar Sekarang</a></aside></div>
</div></section>
@endsection
