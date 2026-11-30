<section class="public-section public-section-ink">
    <div class="container">
        <x-page-header eyebrow="Testimoni" title="Dipercaya oleh pasangan" />
        <div class="row g-3 mt-2">
            @foreach(['Prosesnya sangat mudah. Undangannya terasa personal dan elegan.','Kami bisa membagikannya ke seluruh keluarga hanya dengan satu tautan.','Desainnya premium, hasilnya pun sangat memuaskan.'] as $quote)
                <div class="col-md-4"><article class="testimonial-card"><i class="bi bi-star-fill"></i><blockquote>{{ $quote }}</blockquote><strong>Pasangan Elora</strong></article></div>
            @endforeach
        </div>
    </div>
</section>
