<section class="public-section how-it-works-section" id="cara-kerja">
    @php
        $steps = [
            ['01', 'Buat akun', 'Daftar untuk mulai menggunakan Elea Invitation.'],
            ['02', 'Pilih template', 'Jelajahi katalog dan buka detail desain pilihan Anda.'],
            ['03', 'Personalisasi', 'Isi detail acara dan sesuaikan konten melalui editor.'],
            ['04', 'Atur tamu', 'Tambahkan tamu dan kelola RSVP sesuai kebutuhan acara.'],
            ['05', 'Publikasikan', 'Terbitkan undangan dan bagikan tautannya kepada tamu.'],
        ];
    @endphp
    <div class="container">
        <div class="how-it-works-intro" data-reveal>
            <x-page-header eyebrow="Cara kerja" title="Dari ide menjadi undangan yang siap dibagikan." subtitle="Mulai dari akun Anda, lalu ikuti alur pembuatan undangan yang tersedia." :heading-level="2" />
        </div>
        <div class="how-it-works-steps">
            @foreach($steps as $step)
                <article class="how-it-works-step" data-reveal>
                    <span>{{ $step[0] }}</span><div><h3>{{ $step[1] }}</h3><p>{{ $step[2] }}</p></div>
                </article>
            @endforeach
        </div>
        <div class="text-center mt-4">
            @auth
                <a class="btn btn-gold" href="{{ route('dashboard') }}">Mulai dari Dashboard</a>
            @else
                <a class="btn btn-gold" href="{{ route('register') }}">Daftar dan Mulai</a>
            @endauth
        </div>
    </div>
</section>
