@extends('layouts.public')
@section('title', 'Portofolio')
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Portofolio" title="Cerita yang sudah dibagikan" subtitle="Inspirasi undangan dari berbagai gaya acara." /></div></section>
<section class="public-section"><div class="container"><div class="portfolio-grid portfolio-grid-large">@foreach(['Rania & Bima','Nabila & Reza','Ayu & Dimas','Salma & Arga','Citra & Arman','Mira & Farel'] as $couple)<article><div class="portfolio-placeholder"><span>{{ substr($couple,0,1) }}</span></div><h3>{{ $couple }}</h3><p>Wedding · 12 Desember 2026</p></article>@endforeach</div></div></section>
@endsection
