@extends('layouts.public')
@section('title', 'Preview Template')
@section('content')
<section class="preview-toolbar"><div class="container d-flex align-items-center justify-content-between"><a class="back-link" href="{{ route('mockup.template.detail', ['slug' => $slug]) }}"><i class="bi bi-arrow-left"></i> Detail</a><div class="device-toggle"><button class="active" data-device="mobile"><i class="bi bi-phone"></i><span>Mobile</span></button><button data-device="desktop"><i class="bi bi-display"></i><span>Desktop</span></button></div><a class="btn btn-gold btn-sm" href="{{ route('mockup.checkout') }}">Pilih</a></div></section>
<section class="preview-stage">
    <div class="preview-frame mobile" id="previewFrame">
        <div class="preview-cover">
            <small>THE WEDDING OF</small><div class="preview-monogram">A &amp; K</div><h1>{{ $invitation['couple'][0]['nickname'] }} &amp; {{ $invitation['couple'][1]['nickname'] }}</h1><p>12 Desember 2026</p><button class="btn btn-gold btn-sm" data-mockup-action>Buka Undangan</button>
        </div>
    </div>
</section>
@push('scripts')
<script>
document.querySelectorAll('[data-device]').forEach(function(button){
 button.addEventListener('click',function(){
  document.querySelectorAll('[data-device]').forEach(function(item){item.classList.remove('active')});
  button.classList.add('active');
  document.getElementById('previewFrame').className='preview-frame '+button.dataset.device;
 });
});
</script>
@endpush
@endsection
