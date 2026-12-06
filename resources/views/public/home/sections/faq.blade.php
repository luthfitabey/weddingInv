@php
    $defaultFaqs = [
        ['question' => 'Apakah ada template gratis?', 'answer' => 'Katalog dapat memuat template gratis maupun berbayar. Status dan harga yang berlaku ditampilkan pada kartu serta halaman detail setiap template.'],
        ['question' => 'Bagaimana cara membuat undangan?', 'answer' => 'Daftar akun, pilih template dari katalog, lalu lengkapi dan sesuaikan detail undangan melalui editor.'],
        ['question' => 'Apakah isi template bisa disesuaikan?', 'answer' => 'Anda dapat mengisi informasi acara dan mengubah konten undangan melalui editor yang tersedia. Pilihan visual mengikuti kemampuan masing-masing template.'],
        ['question' => 'Bagaimana cara membeli template berbayar?', 'answer' => 'Buka halaman detail template untuk melihat harga dan lanjutkan melalui proses checkout yang tersedia.'],
        ['question' => 'Apa perbedaan template gratis dan Premium?', 'answer' => 'Katalog menandai status akses pada setiap template. Harga dan cara menggunakannya mengikuti informasi yang tampil di halaman detail.'],
        ['question' => 'Bagaimana undangan dibagikan?', 'answer' => 'Setelah undangan dipublikasikan, bagikan tautan undangan. Daftar tamu juga menyediakan tautan personal untuk penerima.'],
    ];
@endphp
<section class="public-section faq-section" id="faq">
    <div class="container faq-editorial-layout">
        <div data-reveal>
            <span class="eyebrow">Sebelum memulai</span>
            <h2>Hal yang sering ditanyakan.</h2>
            <p>Belum menemukan jawaban? <a href="{{ route('public.contact') }}">Hubungi kami</a>.</p>
        </div>
        <div class="accordion accordion-flush faq-editorial-list" id="homeFaq">
            @if(count($faqs))
                @foreach($faqs as $index => $faq)
                    <div class="accordion-item" data-reveal>
                        <h3 class="accordion-header">
                            <button class="accordion-button {{ $index ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#homeFaq{{ $index }}" aria-expanded="{{ $index ? 'false' : 'true' }}" aria-controls="homeFaq{{ $index }}">{{ $faq->question }}</button>
                        </h3>
                        <div id="homeFaq{{ $index }}" class="accordion-collapse collapse {{ $index ? '' : 'show' }}" data-bs-parent="#homeFaq">
                            <div class="accordion-body">{{ $faq->answer }}</div>
                        </div>
                    </div>
                @endforeach
            @else
                @foreach($defaultFaqs as $index => $faqItem)
                    <div class="accordion-item" data-reveal>
                        <h3 class="accordion-header">
                            <button class="accordion-button {{ $index ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#homeFaq{{ $index }}" aria-expanded="{{ $index ? 'false' : 'true' }}" aria-controls="homeFaq{{ $index }}">{{ $faqItem['question'] }}</button>
                        </h3>
                        <div id="homeFaq{{ $index }}" class="accordion-collapse collapse {{ $index ? '' : 'show' }}" data-bs-parent="#homeFaq">
                            <div class="accordion-body">{{ $faqItem['answer'] }}</div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</section>
