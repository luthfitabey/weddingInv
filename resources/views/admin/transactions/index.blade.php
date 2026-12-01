@extends('layouts.adminlte')
@section('title', 'Transaksi')
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">Daftar Order &amp; Pembayaran</h3></div><div class="card-body">
    <form method="GET" class="form-row mb-3">
        <div class="col-lg-3 mb-2"><input class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Invoice, nama, email"></div>
        <div class="col-lg-2 mb-2"><select class="form-control" name="status"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->value }}</option>@endforeach</select></div>
        <div class="col-lg-2 mb-2"><select class="form-control" name="product_type"><option value="">Semua produk</option><option value="template" @selected(($filters['product_type'] ?? '') === 'template')>Template</option><option value="package" @selected(($filters['product_type'] ?? '') === 'package')>Paket</option></select></div>
        <div class="col-lg-2 mb-2"><select class="form-control" name="method"><option value="">Semua metode</option>@foreach(['qris','va','ewallet','manual','bank_transfer'] as $method)<option value="{{ $method }}" @selected(($filters['method'] ?? '') === $method)>{{ strtoupper($method) }}</option>@endforeach</select></div>
        <div class="col-lg-2 mb-2"><input class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="Dari tanggal"></div>
        <div class="col-lg-2 mb-2"><input class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="Sampai tanggal"></div>
        <div class="col-lg-1 mb-2"><button class="btn btn-admin btn-block">Filter</button></div>
    </form>
    <div class="table-responsive"><table class="table table-striped">
        <thead><tr><th>Invoice</th><th>Pelanggan</th><th>Produk</th><th>Metode</th><th>Total</th><th>Status Order</th><th>Status Pembayaran</th><th>Dibuat</th><th></th></tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr><td>{{ $order->invoice_number }}</td><td>{{ $order->user?->name }}<br><small>{{ $order->user?->email }}</small></td><td>{{ $order->items->pluck('name')->implode(', ') }}</td><td>{{ strtoupper($order->payment?->method ?? '-') }}</td><td>{{ \App\Support\Format::rupiah($order->total) }}</td><td>{{ $order->status->value }}</td><td>{{ $order->payment?->status->value ?? '-' }}</td><td>{{ $order->created_at->format('d M Y H:i') }}</td><td><a class="btn btn-xs btn-outline-admin" href="{{ route('admin.transactions.show', $order) }}">Detail</a> <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.transactions.invoice', $order) }}">Invoice</a></td></tr>
        @empty<tr><td colspan="9" class="text-center">Tidak ada transaksi yang cocok.</td></tr>@endforelse
        </tbody>
    </table></div>
    {{ $orders->links() }}
</div></div>
@endsection
