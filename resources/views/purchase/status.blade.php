@extends('layouts.public')
@section('title','Status Pembayaran')
@section('content')
<section class="purchase-section"><div class="container"><div class="payment-layout"><div class="payment-card status-card"><h1>{{ $order->status->value === 'paid' ? 'Pembayaran Berhasil' : ($order->payment->status->value === 'pending_verification' ? 'Menunggu Verifikasi' : 'Status Pembayaran') }}</h1><p>{{ session('success') ?: 'Status pesanan ditampilkan berdasarkan data transaksi terbaru.' }}</p><div class="status-invoice"><span>{{ $order->invoice_number }}</span><strong>{{ \App\Support\Format::rupiah($order->total) }}</strong></div><a class="btn btn-gold w-100" href="{{ route('purchase.payments') }}">Daftar Pembayaran</a></div></div></div></section>
@endsection
