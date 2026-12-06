@extends('layouts.public')
@section('body_class', 'home-page')
@section('title', $siteSettings['seo.default_title'] ?? $siteSettings['brand.name'] ?? "Elea's Invitation - Undangan Digital Elegan")
@section('meta_description')
    {{ $siteSettings['seo.default_description'] ?? "Abadikan momen istimewamu dalam undangan digital yang elegan, personal, dan berkesan bersama Elea's Invitation." }}
@endsection
@section('content')
@foreach($sections as $section)
    @include('public.home.sections.'.$section)
@endforeach
@push('scripts')
    <script src="{{ asset('js/home.js') }}" defer></script>
@endpush
@endsection
