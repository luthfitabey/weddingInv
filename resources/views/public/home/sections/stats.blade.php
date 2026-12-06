@if(count($templates) || count($packages))
    <section class="public-section public-section-beige product-stats-section" aria-label="Katalog Elea's Invitation">
        <div class="container product-stats">
            @if(count($templates))
                <div><strong>{{ count($templates) }}</strong><span>template pilihan ditampilkan</span></div>
            @endif
            @if(count($packages))
                <div><strong>{{ count($packages) }}</strong><span>paket aktif tersedia</span></div>
            @endif
        </div>
    </section>
@endif
