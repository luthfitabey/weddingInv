<section class="public-section">
    <div class="container">
        <x-page-header eyebrow="Cara Membuat" title="Tiga langkah menuju undangan" />
        <div class="row g-4 mt-2">
            @foreach([['01','Pilih Template','Temukan desain yang paling sesuai.'],['02','Kustomisasi','Lengkapi detail acara dan cerita Anda.'],['03','Bagikan','Publikasikan, unduh QR, dan kirim tautan.']] as $step)
                <div class="col-md-4"><article class="step-card"><span>{{ $step[0] }}</span><h3>{{ $step[1] }}</h3><p>{{ $step[2] }}</p></article></div>
            @endforeach
        </div>
    </div>
</section>
