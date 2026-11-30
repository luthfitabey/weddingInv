@extends('layouts.public')
@section('title','Katalog Template')
@section('meta_description','Temukan template undangan digital premium dan gratis.')
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Template" title="Temukan desain yang terasa seperti Anda" subtitle="Pilih gaya undangan, sesuaikan dengan acara, dan publikasikan." /></div></section>
<section class="catalog-content"><div class="container">
<form class="catalog-toolbar" method="GET">
    <div class="search-box"><i class="bi bi-search"></i><input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Cari template..." aria-label="Cari template"></div>
    <select class="form-select" name="sort" aria-label="Urutkan template" onchange="this.form.submit()"><option value="terbaru" @selected(request('sort','terbaru')==='terbaru')>Terbaru</option><option value="terpopuler" @selected(request('sort')==='terpopuler')>Terpopuler</option><option value="harga-rendah" @selected(request('sort')==='harga-rendah')>Harga terendah</option></select>
</form>
<form class="filter-row" method="GET">
    @foreach(['' => 'Semua'] + $categories->mapWithKeys(fn ($category) => [$category->slug => $category->name])->all() as $slug => $label)
        <button class="filter-chip {{ request('category') === $slug || (!request('category') && $slug === '') ? 'active' : '' }}" type="submit" name="category" value="{{ $slug }}">{{ $label }}</button>
    @endforeach
</form>
<div class="template-card-grid">
@forelse($templates as $template)
<article class="template-card"><div class="template-preview-placeholder"><span class="template-label">{{ $template->is_premium?'Premium':'Gratis' }}</span><div class="template-mini-cover"><small>{{ strtoupper($template->event_type) }}</small><strong>A &amp; K</strong></div></div><div class="template-card-body"><div><h3>{{ $template->name }}</h3><span>{{ $template->category?->name }}</span></div><strong>{{ \App\Support\Format::rupiah($template->price) }}</strong></div><div class="template-card-actions"><a class="btn btn-outline-gold btn-sm" href="{{ route('public.template',$template->slug) }}">Detail</a><a class="btn btn-gold btn-sm" href="{{ route('public.template',$template->slug) }}">Pilih</a></div></article>
@empty
<div class="col-12"><x-empty-state title="Template tidak ditemukan" message="Coba ubah kata kunci atau filter pencarian." /></div>
@endforelse
</div>
<div class="mt-4">{{ $templates->links() }}</div>
</div></section>
@endsection
