@extends('layouts.user-dashboard')
@section('title','Pembayaran')
@section('content')
<div class="dashboard-page-header"><div><p>Riwayat transaksi</p><h1>Pembayaran</h1></div></div>
<div class="dashboard-card"><div class="responsive-table"><table><thead><tr><th>Invoice</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>@forelse($orders as $order)<tr><td><strong>{{ $order->invoice_number }}</strong></td><td>{{ \App\Support\Format::date($order->created_at) }}</td><td>{{ \App\Support\Format::rupiah($order->total) }}</td><td><span class="status-badge">{{ $order->status->value }}</span></td><td><a class="btn btn-dashboard-outline btn-sm" href="{{ route('purchase.invoice',$order) }}">Invoice</a></td></tr>@empty<tr><td colspan="5">Belum ada pembayaran.</td></tr>@endforelse</tbody></table></div><div class="mt-3">{{ $orders->links() }}</div></div>
@endsection
