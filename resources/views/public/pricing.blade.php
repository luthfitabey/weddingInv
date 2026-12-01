@extends('layouts.public')
@section('title', 'Paket dan Harga')
@section('meta_description', 'Bandingkan paket undangan digital dan pilih fitur yang sesuai.')
@section('content')
<section class="catalog-header">
    <div class="container">
        <x-page-header eyebrow="Harga" title="Paket sederhana, fitur lengkap" subtitle="Pilih masa aktif paket dan perpanjang secara manual sesuai kebutuhan." />
    </div>
</section>
<section class="public-section">
    <div class="container">
        @if($activeSubscription)
            <div class="alert alert-success" role="status">
                Paket aktif: <strong>{{ $activeSubscription->packageNameSnapshot() }}</strong>
                @if($activeSubscription->expires_at)
                    sampai {{ \App\Support\Format::date($activeSubscription->expires_at) }}.
                @else
                    tanpa batas waktu.
                @endif
            </div>
        @endif

        <div class="row g-4 mb-4">
            @forelse($packages as $package)
                <div class="col-md-6 col-xl-4">
                    <article class="pricing-card h-100 p-4 border rounded {{ $package->is_featured ? 'border-warning' : '' }}">
                        <h2 class="h4">{{ $package->name }}</h2>
                        @if($package->description)<p>{{ $package->description }}</p>@endif
                        <p class="h3">{{ \App\Support\Format::rupiah($package->current_price) }}</p>
                        @if($package->duration_days)
                            <p>{{ $package->duration_days }} hari aktif</p>
                        @else
                            <p>Masa aktif tanpa batas waktu</p>
                        @endif
                        <ul>
                            @foreach($package->features as $feature)
                                <li>{{ $feature->is_included ? 'Termasuk' : 'Tidak termasuk' }}: {{ $feature->name }}</li>
                            @endforeach
                            <li>{{ $package->invitation_quota }} undangan, {{ $package->guest_quota }} tamu, {{ $package->gallery_quota }} foto</li>
                        </ul>
                        @auth
                            @if($activeSubscription)
                                @if($activeSubscription->package_id === $package->id && $activeSubscription->expires_at)
                                    <a class="btn btn-gold w-100" href="{{ route('purchase.package.checkout', $package->slug) }}">Perpanjang Paket</a>
                                @else
                                    <button class="btn btn-outline-secondary w-100" disabled>Paket sudah aktif</button>
                                @endif
                            @elseif($package->current_price < 1)
                                <button class="btn btn-outline-secondary w-100" disabled>Paket gratis</button>
                            @else
                                <a class="btn btn-gold w-100" href="{{ route('purchase.package.checkout', $package->slug) }}">Pilih Paket</a>
                            @endif
                        @else
                            <a class="btn btn-gold w-100" href="{{ route('login') }}">Masuk untuk Memilih Paket</a>
                        @endauth
                    </article>
                </div>
            @empty
                <div class="col-12"><x-empty-state title="Belum ada paket aktif" /></div>
            @endforelse
        </div>

        <div class="accordion mt-5" id="pricingFaq">
            @forelse($faqs as $index => $faq)
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $index ? 'collapsed' : '' }}" data-bs-toggle="collapse" data-bs-target="#pricingFaq{{ $index }}">
                            {{ $faq->question }}
                        </button>
                    </h2>
                    <div id="pricingFaq{{ $index }}" class="accordion-collapse collapse {{ $index ? '' : 'show' }}" data-bs-parent="#pricingFaq">
                        <div class="accordion-body">{{ $faq->answer }}</div>
                    </div>
                </div>
            @empty
                <x-empty-state title="Belum ada FAQ" />
            @endforelse
        </div>
    </div>
</section>
@endsection
