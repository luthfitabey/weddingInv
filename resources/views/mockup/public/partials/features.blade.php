<section class="public-section">
    <div class="container">
        <x-page-header eyebrow="Keunggulan" title="Semua yang Anda butuhkan" subtitle="Didesain agar proses membuat undangan terasa ringan dan menyenangkan." />
        <div class="row g-3 mt-2">
            @foreach([['bi-pencil-square','Editor Visual','Ubah teks, foto, warna, dan musik dalam satu layar.'],['bi-phone','Responsif Sempurna','Mulus di ponsel, tablet, maupun layar desktop.'],['bi-people','Kelola Tamu','Daftar tamu, kirim tautan, dan pantau RSVP dengan mudah.'],['bi-shield-check','Siap Dipublikasi','Tautan personal, SEO, dan privasi undangan Anda.']] as $feature)
                <div class="col-md-6 col-lg-3">
                    <article class="feature-card"><i class="bi {{ $feature[0] }}"></i><h3>{{ $feature[1] }}</h3><p>{{ $feature[2] }}</p></article>
                </div>
            @endforeach
        </div>
    </div>
</section>
