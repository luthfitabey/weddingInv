@extends('layouts.public')
@section('title', $siteSettings['seo.default_title'] ?? $siteSettings['brand.name'] ?? "Elea's Invitation - Undangan Digital Elegan")
@section('meta_description', $siteSettings['seo.default_description'] ?? 'Buat undangan digital elegan dengan template premium, RSVP, daftar tamu, dan amplop digital.')
@section('content')
@foreach($sections as $section)
    @include('public.home.sections.'.$section)
@endforeach
@endsection
