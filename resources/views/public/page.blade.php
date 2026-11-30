@extends('layouts.public')
@section('title',$page->meta_title ?: $page->title)
@section('meta_description',$page->meta_description ?: $page->excerpt)
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Informasi" title="{{ $page->title }}" /></div></section>
<section class="public-section"><div class="container prose-container">{!! nl2br(e($page->content)) !!}</div></section>
@endsection
