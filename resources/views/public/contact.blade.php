@extends('layouts.public')
@section('title','Kontak')
@section('meta_description',"Hubungi tim Elea's Invitation.")
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Hubungi Kami" title="Ada pertanyaan? Kami siap membantu" /></div></section>
<section class="public-section"><div class="container"><div class="contact-layout">
    <div><h2>Informasi Kontak</h2><div class="contact-info">
        @if($contactEmail)<a href="mailto:{{ $contactEmail }}"><i class="bi bi-envelope"></i><span><small>Email</small>{{ $contactEmail }}</span></a>@endif
        @if($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i><span><small>WhatsApp</small>{{ $whatsappDisplay }}</span></a>@endif
        @unless($contactEmail || $whatsappUrl)<p role="status">Informasi kontak belum tersedia.</p>@endunless
    </div></div>
    <form class="contact-form" method="POST" action="{{ route('public.contact.store') }}">@csrf
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        <div class="row g-3">
            <div class="col-md-6"><x-form-field label="Nama" name="name" placeholder="Nama Anda" value="{{ old('name') }}" /></div>
            <div class="col-md-6"><x-form-field label="Email" name="email" type="email" placeholder="nama@email.com" value="{{ old('email') }}" /></div>
            <div class="col-12"><label class="form-label" for="subject">Subjek</label><input id="subject" name="subject" class="form-control" value="{{ old('subject') }}"></div>
            <div class="col-12"><label class="form-label" for="message">Pesan</label><textarea id="message" name="message" class="form-control" rows="5">{{ old('message') }}</textarea>@error('message')<small class="text-danger">{{ $message }}</small>@enderror</div>
            <div class="col-12"><button class="btn btn-gold" type="submit">Kirim Pesan</button></div>
        </div>
    </form>
</div></div></section>
@endsection
