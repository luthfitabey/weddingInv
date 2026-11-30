@extends('layouts.public')
@section('title','Pertanyaan Umum')
@section('meta_description',"Temukan jawaban atas pertanyaan seputar Elea's Invitation.")
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Pusat Bantuan" title="Pertanyaan yang sering diajukan" /></div></section>
<section class="public-section"><div class="container"><div class="accordion" id="faqPage">@forelse($faqs as $index=>$faq)<div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button {{ $index?'collapsed':'' }}" data-bs-toggle="collapse" data-bs-target="#faqPage{{ $index }}">{{ $faq->question }}</button></h2><div id="faqPage{{ $index }}" class="accordion-collapse collapse {{ $index?'':'show' }}" data-bs-parent="#faqPage"><div class="accordion-body">{{ $faq->answer }}</div></div></div>@empty<x-empty-state title="Belum ada FAQ" />@endforelse</div></div></section>
@endsection
