@if(count($testimonials))
    <section class="public-section public-section-ink testimonials-section">
        <div class="container">
            <x-page-header eyebrow="Cerita dari pelanggan" title="Kata mereka tentang pengalamannya." :heading-level="2" />
            <div class="row g-4 mt-2">
                @foreach($testimonials as $testimonial)
                    <div class="col-md-6 col-xl-4" data-reveal>
                        <article class="testimonial-card"><i class="bi bi-quote" aria-hidden="true"></i><blockquote>{{ $testimonial->quote }}</blockquote><strong>{{ $testimonial->name }}</strong></article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@else
    <section class="public-section public-section-ink brand-promise-section">
        <div class="container" data-reveal>
            <span class="eyebrow">The beginning of forever</span>
            <p>Undangan bukan hanya tentang tanggal dan tempat. Ia adalah cara pertama untuk mengajak orang-orang terkasih menjadi bagian dari cerita Anda.</p>
        </div>
    </section>
@endif
