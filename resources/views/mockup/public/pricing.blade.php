@extends('layouts.public')
@section('title', 'Paket dan Harga')
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Harga" title="Paket sederhana, fitur lengkap" subtitle="Satu pembayaran untuk undangan digital yang siap dibagikan." /></div></section>
<section class="public-section"><div class="container">
<div class="pricing-table">
<div class="pricing-row pricing-table-head"><div>Fitur</div><div><strong>Gratis</strong><span>Rp 0</span></div><div class="featured"><strong>Essential</strong><span>Rp 149.000</span></div><div><strong>Signature</strong><span>Rp 249.000</span></div></div>
@foreach(['Template undangan','Galeri foto','Daftar tamu & QR','RSVP & ucapan','Amplop digital','Musik latar','Hapus merek','Dukungan prioritas'] as $index => $feature)
<div class="pricing-row"><div>{{ $feature }}</div><div><i class="bi {{ $index < 4 ? 'bi-check2' : 'bi-dash' }}"></i></div><div><i class="bi bi-check2"></i></div><div><i class="bi bi-check2"></i></div></div>
@endforeach
</div>
<div class="accordion mt-5" id="pricingFaq">@foreach([['Apakah bisa upgrade?','Ya, paket dapat ditingkatkan dari halaman Pembayaran.'],['Berapa lama paket aktif?','Paket aktif sesuai masa aktif undangan yang dipilih.']] as $index => $faq)<div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button {{ $index ? 'collapsed' : '' }}" data-bs-toggle="collapse" data-bs-target="#pfaq{{ $index }}">{{ $faq[0] }}</button></h2><div id="pfaq{{ $index }}" class="accordion-collapse collapse {{ $index ? '' : 'show' }}" data-bs-parent="#pricingFaq"><div class="accordion-body">{{ $faq[1] }}</div></div></div>@endforeach</div>
</div></section>
@endsection
