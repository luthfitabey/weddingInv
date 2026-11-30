<section class="public-section public-section-beige"><div class="container"><x-page-header eyebrow="Paket" title="Pilih paket yang tepat" subtitle="Mulai gratis atau buka semua fitur premium." />
    <div class="row g-3 mt-2">
        @forelse($packages as $package)
            <div class="col-md-4"><article class="pricing-card {{ $package->is_featured ? 'featured' : '' }}"><h3>{{ $package->name }}</h3><strong>{{ \App\Support\Format::rupiah($package->current_price) }}</strong>@if($package->current_price < $package->price)<del class="text-muted ml-2">{{ \App\Support\Format::rupiah($package->price) }}</del>@endif<p>{{ $package->invitation_quota }} undangan · {{ $package->guest_quota }} tamu</p><a class="btn {{ $package->is_featured ? 'btn-gold' : 'btn-outline-gold' }} w-100" href="{{ route('public.pricing') }}">Lihat Paket</a></article></div>
        @empty<div class="col-12"><x-empty-state title="Paket belum tersedia" message="Paket akan ditampilkan setelah dikonfigurasi." /></div>@endforelse
    </div>
</div></section>
