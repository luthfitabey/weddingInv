<section class="public-section pricing-section" id="harga">
    <div class="container">
        <div class="section-heading-row" data-reveal>
            <x-page-header eyebrow="Harga dan paket" title="Pilih yang sesuai untuk hari istimewa Anda." subtitle="Harga paket di bawah mengikuti pengaturan aktif Elea's Invitation." :heading-level="2" />
            <a class="text-link" href="{{ route('public.pricing') }}">Bandingkan paket <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="pricing-choices" data-reveal aria-label="Tiga cara memperoleh undangan Elea's Invitation">
            <div class="pricing-choice">
                <h3>Template gratis</h3>
                <p>Tanpa biaya. Daftar akun, pilih template berlabel Gratis di katalog, lalu mulai susun undangan Anda.</p>
            </div>
            <div class="pricing-choice">
                <h3>Template individual</h3>
                <p>Template berbayar dibeli per desain. Harga tertera jelas di kartu dan halaman detail sebelum checkout.</p>
            </div>
            <div class="pricing-choice">
                <h3>Paket premium</h3>
                <p>Berlangganan dengan kuota undangan, tamu, dan galeri sesuai masing-masing paket. Masa aktif mengikuti durasi paket.</p>
            </div>
        </div>
        <div class="row g-4 mt-2">
            @forelse($packages as $package)
                <div class="col-md-6 col-xl-4" data-reveal>
                    <article class="pricing-card editorial-pricing-card {{ $package->is_featured ? 'featured' : '' }}">
                        @if($package->is_featured)<span class="popular-label">Pilihan unggulan</span>@endif
                        <h3>{{ $package->name }}</h3>
                        @if($package->description)<p>{{ $package->description }}</p>@endif
                        <strong>{{ \App\Support\Format::rupiah($package->current_price) }}</strong>
                        @if($package->current_price < $package->price)<del>{{ \App\Support\Format::rupiah($package->price) }}</del>@endif
                        <p>{{ $package->duration_days ? $package->duration_days.' hari aktif' : 'Masa aktif tanpa batas waktu' }}</p>
                        <ul>
                            <li>{{ $package->invitation_quota }} undangan</li>
                            <li>{{ $package->guest_quota }} tamu</li>
                            <li>{{ $package->gallery_quota }} foto galeri</li>
                        </ul>
                        <a class="btn {{ $package->is_featured ? 'btn-gold' : 'btn-outline-gold' }} w-100" href="{{ route('public.pricing') }}">Lihat detail paket</a>
                    </article>
                </div>
            @empty
                <div class="col-12"><x-empty-state title="Paket belum tersedia" message="Informasi paket akan tampil setelah dikonfigurasi." /></div>
            @endforelse
        </div>
        <p class="pricing-footnote">Lihat contoh desain dan harga setiap template di <a href="{{ route('public.templates') }}">katalog template</a>.</p>
    </div>
</section>
