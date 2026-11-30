<section class="public-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4"><x-page-header eyebrow="FAQ" title="Pertanyaan umum" /></div>
            <div class="col-lg-8">
                <div class="accordion accordion-flush" id="homeFaq">
                    @foreach([['Berapa lama undangan dapat dibuat?','Undangan dapat disiapkan dalam hitungan menit setelah detail acara dilengkapi.'],['Bisakah mengubah template?','Anda dapat memilih ulang template dari halaman Template Saya.'],['Apakah dapat dibagikan via WhatsApp?','Ya, tautan undangan dapat langsung dibagikan ke WhatsApp.']] as $index => $item)
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button {{ $index ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#home-faq-{{ $index }}">{{ $item[0] }}</button></h2>
                            <div id="home-faq-{{ $index }}" class="accordion-collapse collapse {{ $index ? '' : 'show' }}" data-bs-parent="#homeFaq"><div class="accordion-body">{{ $item[1] }}</div></div>
                        </div>
                    @endforeach
                </div>
                <a class="btn btn-outline-gold mt-4" href="{{ route('mockup.faq') }}">Lihat Semua FAQ</a>
            </div>
        </div>
    </div>
</section>
