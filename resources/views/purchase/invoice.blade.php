@extends('layouts.public')
@section('title','Invoice')
@section('content')
<section class="invoice-section"><div class="container"><article class="invoice-paper"><header><div class="brand-mark"><x-brand-logo /></div><div><small>INVOICE</small><strong>{{ $order->invoice_number }}</strong></div></header>
<div class="invoice-meta"><div><small>Nama</small><strong>{{ $order->user->name }}</strong><p>{{ $order->user->email }}</p></div><div><small>Tanggal transaksi</small><strong>{{ \App\Support\Format::date($order->created_at) }}</strong></div><div><small>Status pembayaran</small><strong>{{ $order->status->value }}</strong></div><div><small>Metode pembayaran</small><strong>{{ $order->payment?->method ?? '—' }}</strong></div></div>
<table><thead><tr><th>Produk</th><th>Tipe</th><th>Jumlah</th><th>Total</th></tr></thead><tbody>
@foreach($order->items as $item)
    <tr>
        <td>
            <strong>{{ $item->name }}</strong>
            @if($item->product_snapshot['slug'] ?? null)<small>{{ $item->product_snapshot['slug'] }}</small>@endif
            @if($item->product_type === 'package')
                <small>{{ ($item->product_snapshot['duration_days'] ?? null) ? $item->product_snapshot['duration_days'].' hari' : 'Tanpa batas waktu' }} · {{ $item->product_snapshot['invitation_quota'] ?? 0 }} undangan, {{ $item->product_snapshot['guest_quota'] ?? 0 }} tamu, {{ $item->product_snapshot['gallery_quota'] ?? 0 }} foto</small>
                @foreach($item->product_snapshot['features'] ?? [] as $feature)
                    <small>{{ $feature['is_included'] ? 'Termasuk' : 'Tidak termasuk' }}: {{ $feature['name'] }}</small>
                @endforeach
            @endif
        </td>
        <td>{{ $item->product_type === 'package' ? 'Paket' : 'Template' }}</td>
        <td>{{ $item->quantity }}</td>
        <td>{{ \App\Support\Format::rupiah($item->unit_price * $item->quantity) }}</td>
    </tr>
@endforeach
</tbody></table>
<div class="invoice-total"><span>Subtotal <strong>{{ \App\Support\Format::rupiah($order->subtotal) }}</strong></span>@if($order->voucher_code_snapshot)<span>Voucher <strong>{{ $order->voucher_code_snapshot }}</strong></span>@endif<span>Diskon <strong>{{ \App\Support\Format::rupiah($order->discount) }}</strong></span><span class="grand"><strong>Total pembayaran</strong><strong>{{ \App\Support\Format::rupiah($order->total) }}</strong></span></div>
@if($subscription)<p>Masa aktif paket: {{ \App\Support\Format::date($subscription->started_at) }} – {{ $subscription->expires_at ? \App\Support\Format::date($subscription->expires_at) : 'tanpa batas waktu' }}</p>@endif
</article></div></section>
@endsection
