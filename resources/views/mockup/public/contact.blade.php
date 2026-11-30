@extends('layouts.public')
@section('title', 'Kontak')
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Hubungi Kami" title="Ada pertanyaan? Kami siap membantu" /></div></section>
<section class="public-section"><div class="container"><div class="contact-layout"><div><h2>Informasi Kontak</h2><div class="contact-info"><p>Informasi kontak belum tersedia.</p></div></div><form class="contact-form" onsubmit="event.preventEvent(); return false;"><div class="row g-3"><div class="col-md-6"><x-form-field label="Nama" name="name" placeholder="Nama Anda" /></div><div class="col-md-6"><x-form-field label="Email" name="email" type="email" placeholder="nama@email.com" /></div><div class="col-12"><label class="form-label" for="message">Pesan</label><textarea id="message" class="form-control" rows="5" placeholder="Tuliskan pertanyaan Anda"></textarea></div><div class="col-12"><button class="btn btn-gold" type="button" data-mockup-action>Kirim Pesan</button></div></div></form></div></div></section>
@endsection
