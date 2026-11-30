<section class="public-section public-section-beige">
    <div class="container">
        <x-page-header eyebrow="Paket" title="Pilih paket yang tepat" subtitle="Mulai gratis atau buka semua fitur premium." />
        <div class="row g-3 mt-2">
            @foreach([['Gratis','Rp 0','Fitur dasar',false],['Essential','Rp 149.000','Undangan & RSVP',true],['Signature','Rp 249.000','Semua fitur premium',true]] as $package)
                <div class="col-md-4">
                    <article class="pricing-card {{ $package[3] ? 'featured' : '' }}">
                        @if($package[3])<span class="popular-label">Populer</span>@endif
                        <h3>{{ $package[0] }}</h3><strong>{{ $package[1] }}</strong><p>{{ $package[2] }}</p>
                        <a class="btn {{ $package[3] ? 'btn-gold' : 'btn-outline-gold' }} w-100" href="{{ route('mockup.checkout') }}">Pilih Paket</a>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
