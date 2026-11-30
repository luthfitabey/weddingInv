@extends('layouts.user-dashboard')
@section('title', 'QR Tamu')
@section('content')
<div class="dashboard-page-header"><div><p>{{ $invitation->title }}</p><h1>QR {{ $guest->name }}</h1></div><a class="btn btn-dashboard-outline" href="{{ route('invitation.guests.index', $invitation) }}">Kembali</a></div>
<section class="dashboard-card text-center">
    <div class="guest-qr-image">{!! $qrSvg !!}</div>
    <p class="mt-3">{{ $guest->name }}</p>
    <p><code>{{ $guest->personalUrl() }}</code></p>
    <div class="d-flex justify-content-center gap-2">
        <a class="btn btn-dashboard" href="{{ route('invitation.guests.qr.download', [$invitation, $guest]) }}">Unduh QR SVG</a>
        <button class="btn btn-dashboard-outline" type="button" onclick="window.print()">Cetak</button>
    </div>
</section>
@push('styles')
<style>
.guest-qr-image svg{width:min(360px,100%);height:auto}.dashboard-card code{overflow-wrap:anywhere}
@media print{.dashboard-sidebar,.dashboard-topbar,.dashboard-page-header,.toast-container{display:none!important}.dashboard-shell{margin:0}.dashboard-content{padding:0}.guest-qr-image svg{width:3in}}
</style>
@endpush
@endsection
