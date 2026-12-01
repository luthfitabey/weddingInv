@extends('layouts.user-dashboard')
@section('title',"Dashboard - Elea's Invitation")
@section('content')
<div class="dashboard-page-header"><div><p>{{ now()->translatedFormat('l, d F Y') }}</p><h1>Selamat datang, {{ auth()->user()->name }}</h1></div><a class="btn btn-dashboard" href="{{ route('invitation.index') }}"><i class="bi bi-plus-lg me-2"></i>Buat Undangan</a></div>
<div class="dashboard-stats">
    <article><div class="stat-icon gold"><i class="bi bi-envelope-heart"></i></div><div><span>Total Undangan</span><strong>{{ $invitationCount }}</strong><small>Data akun Anda</small></div></article>
    <article><div class="stat-icon sage"><i class="bi bi-people"></i></div><div><span>Total Tamu</span><strong>{{ $guestCount }}</strong><small>Dari semua undangan</small></div></article>
    <article><div class="stat-icon blue"><i class="bi bi-box-seam"></i></div><div><span>Subscription Aktif</span><strong>{{ $subscriptions->count() }}</strong><small>@if($activeSubscription){{ $activeSubscription->packageNameSnapshot() }}@else Tidak ada paket aktif @endif</small></div></article>
    <article><div class="stat-icon rose"><i class="bi bi-receipt"></i></div><div><span>Transaksi</span><strong>{{ $orders->count() }}</strong><small><a href="{{ route('purchase.payments') }}">Lihat riwayat</a></small></div></article>
</div>
<section class="dashboard-card mt-4">
    <div class="card-heading"><div><span>Subscription</span><h2>Status dan fitur paket</h2></div><a href="{{ route('public.pricing') }}">Lihat paket</a></div>
    @if($activeSubscription)
        <p><strong>{{ $activeSubscription->packageNameSnapshot() }}</strong> · Aktif sejak {{ \App\Support\Format::date($activeSubscription->started_at) }}.
            @if($activeSubscription->expires_at)
                Berakhir {{ \App\Support\Format::date($activeSubscription->expires_at) }}
                ({{ max(0, now()->startOfDay()->diffInDays($activeSubscription->expires_at->copy()->startOfDay(), false)) }} hari tersisa).
            @else
                Tanpa tanggal berakhir.
            @endif
        </p>
        <p>{{ $activeSubscription->quota('invitation_quota') ?? 'Tanpa batas' }} undangan, {{ $activeSubscription->quota('guest_quota') ?? 'Tanpa batas' }} tamu per undangan, {{ $activeSubscription->quota('gallery_quota') ?? 'Tanpa batas' }} foto per undangan.</p>
        <ul class="mb-3">@foreach($activeSubscription->featuresSnapshot() as $feature)<li>{{ $feature['is_included'] ? 'Termasuk' : 'Tidak termasuk' }}: {{ $feature['name'] }}</li>@endforeach</ul>
        @if($activeSubscription->expires_at)
            <a class="btn btn-dashboard-outline btn-sm" href="{{ route('purchase.package.checkout', $activeSubscription->package->slug) }}">Perpanjang paket</a>
        @endif
    @else
        <p>Tidak ada subscription aktif. Riwayat dan undangan tetap tersimpan.</p>
    @endif
    @if($subscriptionHistory->isNotEmpty())
        <h3 class="h6 mt-4">Riwayat subscription</h3>
        <div class="responsive-table"><table><thead><tr><th>Paket</th><th>Status</th><th>Periode</th><th>Invoice</th></tr></thead><tbody>
            @foreach($subscriptionHistory as $subscription)
                @php
                    $displayStatus = $subscription->started_at?->isFuture()
                        ? 'Terjadwal'
                        : ($subscription->status === 'active' && $subscription->expires_at?->lte(now()) ? 'Kedaluwarsa' : $subscription->status);
                @endphp
                <tr>
                    <td>{{ $subscription->packageNameSnapshot() }}</td>
                    <td>{{ ucfirst($displayStatus) }}</td>
                    <td>{{ $subscription->started_at ? \App\Support\Format::date($subscription->started_at) : 'Menunggu pembayaran' }} – {{ $subscription->expires_at ? \App\Support\Format::date($subscription->expires_at) : 'Tanpa batas' }}</td>
                    <td>@if($subscription->order)<a href="{{ route('purchase.invoice', $subscription->order) }}">{{ $subscription->order->invoice_number }}</a>@else—@endif</td>
                </tr>
            @endforeach
        </tbody></table></div>
    @endif
</section>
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
        @forelse($orders as $order)<tr><td>{{ $order->invoice_number }}</td><td><span class="badge badge-light">{{ $order->items->pluck('product_type')->map(fn ($type) => $type === 'package' ? 'Subscription' : 'Template satuan')->unique()->join(', ') }}</span><br>{{ $order->items->pluck('name')->join(', ') }}</td><td>{{ \App\Support\Format::rupiah($order->total) }}</td><td>{{ $order->status->value }}</td><td><a class="btn btn-dashboard-outline btn-sm" href="{{ route('purchase.invoice', $order) }}">Invoice</a></td></tr>@empty<tr><td colspan="5">Belum ada transaksi.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
