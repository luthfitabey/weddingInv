@extends('layouts.public')
@php($pageTitle = $page?->title ?? $legalTitle ?? 'Informasi')
@section('title', $isPublished ? ($page?->meta_title ?: $pageTitle) : $pageTitle.' - Belum Dipublikasikan')
@section('meta_description', $isPublished ? ($page?->meta_description ?: $page?->excerpt ?: "Informasi resmi Elea's Invitation.") : 'Dokumen ini belum dipublikasikan dan bukan kebijakan resmi.')
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Informasi" :title="$pageTitle" /></div></section>
<section class="public-section"><div class="container prose-container">
    @if($isPublished && $page)
        {!! nl2br(e($page->content)) !!}
    @elseif($isPreview && $page)
        <div class="alert alert-warning" role="status">Pratinjau draf. Konten ini belum dipublikasikan dan bukan dokumen resmi.</div>
        {!! nl2br(e($page->content)) !!}
    @else
        <div class="alert alert-info" role="status">
            <h2 class="h5">{{ $pageTitle }} belum dipublikasikan</h2>
            <p class="mb-0">Dokumen ini belum disetujui untuk publik dan bukan kebijakan resmi. Silakan kembali lagi nanti.</p>
        </div>
    @endif
</div></section>
@endsection
