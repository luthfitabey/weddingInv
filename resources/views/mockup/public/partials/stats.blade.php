<section class="public-section section-tight">
    <div class="container">
        <div class="row g-3">
            @foreach($stats as $index => $stat)
                <div class="col-6 col-lg-3"><x-stat-card :value="$stat['value']" :label="$stat['label']" :icon="$index === 0 ? 'bi-send' : ($index === 1 ? 'bi-grid' : ($index === 2 ? 'bi-credit-card' : 'bi-heart'))" /></div>
            @endforeach
        </div>
    </div>
</section>
