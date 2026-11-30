@extends('layouts.public')
@section('title', 'Katalog Template')
@section('content')
<section class="catalog-header">
    <div class="container"><x-page-header eyebrow="Template" title="Temukan desain yang terasa seperti Anda" subtitle="Pilih gaya undangan, sesuaikan dengan acara, dan publikasi dalam satu platform." /></div>
</section>
<section class="catalog-content">
    <div class="container">
        <div class="catalog-toolbar">
            <div class="search-box"><i class="bi bi-search"></i><input class="form-control" type="search" placeholder="Cari template..." aria-label="Cari template"></div>
            <select class="form-select" aria-label="Urutkan template"><option>Terbaru</option><option>Terpopuler</option><option>Harga terendah</option></select>
        </div>
        <div class="filter-row">
            @foreach(['Semua','Elegant','Romantis','Tradisional','Modern'] as $category)<button class="filter-chip {{ $loop->first ? 'active' : '' }}">{{ $category }}</button>@endforeach
            <button class="filter-chip" data-mockup-action>Paket &amp; Harga</button>
        </div>
        <div class="template-card-grid" id="templateGrid">
            @foreach($templates as $template)
                <article class="template-card">
                    <div class="template-preview-placeholder"><span class="template-label">{{ $template['label'] }}</span><div class="template-mini-cover"><small>SAVE THE DATE</small><strong>A &amp; K</strong></div></div>
                    <div class="template-card-body"><div><h3>{{ $template['name'] }}</h3><span>{{ $template['category'] }}</span></div><strong>{{ $template['price'] }}</strong></div>
                    <div class="template-card-actions"><a class="btn btn-outline-gold btn-sm" href="{{ route('mockup.template.preview', ['slug' => $template['slug']]) }}">Preview</a><a class="btn btn-gold btn-sm" href="{{ route('mockup.template.detail', ['slug' => $template['slug']]) }}">Pilih</a></div>
                </article>
            @endforeach
        </div>
        <nav class="catalog-pagination" aria-label="Navigasi halaman"><button class="btn btn-outline-gold" disabled><i class="bi bi-chevron-left"></i></button><button class="page-number active">1</button><button class="page-number">2</button><button class="page-number">3</button><button class="btn btn-outline-gold"><i class="bi bi-chevron-right"></i></button></nav>
    </div>
</section>
@endsection
