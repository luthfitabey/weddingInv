<section class="final-cta-section" id="mulai">
    <div class="container final-cta-content" data-reveal>
        <span class="eyebrow">Your story starts here</span>
        <h2>Make Your Special Day Unforgettable.</h2>
        <p>Mulai rangkai undangan digital untuk momen yang paling berarti.</p>
        @auth
            <a class="btn btn-hero-primary" href="{{ route('dashboard') }}">Buat Undangan Sekarang <i class="bi bi-arrow-up-right"></i></a>
        @else
            <a class="btn btn-hero-primary" href="{{ route('register') }}">Buat Undangan Sekarang <i class="bi bi-arrow-up-right"></i></a>
        @endauth
    </div>
</section>
