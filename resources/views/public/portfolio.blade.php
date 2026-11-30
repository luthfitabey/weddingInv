@extends('layouts.public')
@section('title','Portofolio')
@section('meta_description',"Lihat portofolio undangan digital Elea's Invitation.")
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Portofolio" title="Cerita yang sudah dibagikan" subtitle="Inspirasi undangan dari berbagai gaya acara." /></div></section>
<section class="public-section"><div class="container"><div class="portfolio-grid portfolio-grid-large">@forelse($portfolios as $portfolio)<article><div class="portfolio-placeholder"><span>{{ \Illuminate\Support\Str::substr($portfolio->title,0,1) }}</span></div><h3>{{ $portfolio->title }}</h3><p>{{ $portfolio->event_type }}</p></article>@empty<x-empty-state title="Belum ada portofolio" message="Portofolio akan ditambahkan oleh administrator." />@endforelse</div><div class="mt-4">{{ $portfolios->links() }}</div></div></section>
@endsection
