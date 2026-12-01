@extends('layouts.user-dashboard')
@section('title',"Dashboard - Elea's Invitation")
@section('content')
<div class="dashboard-page-header"><div><p>{{ now()->translatedFormat('l, d F Y') }}</p><h1>Selamat datang, {{ auth()->user()->name }}</h1></div><a class="btn btn-dashboard" href="{{ route('invitation.index') }}"><i class="bi bi-plus-lg me-2"></i>Buat Undangan</a></div>
<div class="dashboard-stats">
    <article><div class="stat-icon gold"><i class="bi bi-envelope-heart"></i></div><div><span>Total Undangan</span><strong>{{ $invitationCount }}</strong><small>Data akun Anda</small></div></article>
    <article><div class="stat-icon sage"><i class="bi bi-people"></i></div><div><span>Total Tamu</span><strong>{{ $guestCount }}</strong><small>Dari semua undangan</small></div></article>
    <article><div class="stat-icon blue"><i class="bi bi-box-seam"></i></div><div><span>Paket Aktif</span><strong>{{ $subscriptions->count() }}</strong><small>@if($subscriptions->first()){{ $subscriptions->first()->package->name }}@else Tidak ada paket aktif @endif</small></div></article>
    <article><div class="stat-icon rose"><i class="bi bi-receipt"></i></div><div><span>Transaksi</span><strong>{{ $orders->count() }}</strong><small><a href="{{ route('purchase.payments') }}">Lihat riwayat</a></small></div></article>
</div>
<div class="dashboard-grid">
    <section class="dashboard-card invitation-overview"><div class="card-heading"><div><span>Undangan</span><h2>Undangan Terbaru</h2></div><a href="{{ route('invitation.index') }}">Lihat semua</a></div>
        <div class="responsive-table"><table><thead><tr><th>Judul</th><th>Template</th><th>Status</th><th>Tamu</th><th></th></tr></thead><tbody>
            @forelse($invitations as $invitation)<tr><td>{{ $invitation->title }}</td><td>{{ $invitation->template->name }}</td><td>{{ $invitation->status->value }}</td><td>{{ $invitation->guests_count }}</td><td><a class="btn btn-dashboard-outline btn-sm" href="{{ route('invitation.editor', $invitation) }}">Edit</a></td></tr>
            @empty<tr><td colspan="5">Anda belum memiliki undangan.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    <section class="dashboard-card activity-card"><div class="card-heading"><div><span>Akses</span><h2>Template yang Dimiliki</h2></div></div>
        <div class="activity-list">@forelse($templates as $template)<article><i class="bi bi-check-circle-fill success"></i><div><strong>{{ $template->name }}</strong><span>{{ $template->is_premium ? 'Premium' : 'Gratis' }}</span><form method="POST" action="{{ route('invitation.create') }}">@csrf<input type="hidden" name="template_id" value="{{ $template->id }}"><button class="btn btn-dashboard-outline btn-sm mt-2" type="submit">Gunakan Template</button></form></div></article>@empty<p>Belum ada template yang dapat digunakan. <a href="{{ route('public.templates') }}">Jelajahi katalog</a>.</p>@endforelse</div>
    </section>
</div>
<section class="dashboard-card mt-4"><div class="card-heading"><div><span>Pembelian</span><h2>Riwayat Terbaru</h2></div><a href="{{ route('purchase.payments') }}">Semua transaksi</a></div>
    <div class="responsive-table"><table><thead><tr><th>Invoice</th><th>Produk</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($orders as $order)<tr><td>{{ $order->invoice_number }}</td><td>{{ $order->items->pluck('name')->join(', ') }}</td><td>{{ \App\Support\Format::rupiah($order->total) }}</td><td>{{ $order->status->value }}</td><td><a class="btn btn-dashboard-outline btn-sm" href="{{ route('purchase.invoice', $order) }}">Invoice</a></td></tr>@empty<tr><td colspan="5">Belum ada transaksi.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
