@extends('layouts.public')

@section('title', 'Indeks Mockup - Elora Invitation')

@section('content')
<section class="mockup-index-hero">
    <div class="container">
        <x-page-header
            eyebrow="Review Prototype"
            title="Indeks Semua Halaman Mockup"
            subtitle="Kumpulan rute frontend untuk meninjau seluruh platform Elora Invitation."
        />
        <div class="mockup-progress" aria-label="Progres mockup">
            <div class="progress-bar" style="width: 12%" role="progressbar" aria-valuenow="12" aria-valuemin="0" aria-valuemax="100"></div>
            <span>Batch 1 aktif</span>
        </div>
    </div>
</section>

<section class="mockup-index-content">
    <div class="container">
        @foreach($groups as $group => $pages)
            <div class="mockup-group">
                <div class="mockup-group-heading">
                    <h2>{{ $group }}</h2>
                    <span>{{ count($pages) }} halaman</span>
                </div>
                <div class="mockup-page-grid">
                    @foreach($pages as $page)
                        @php
                            $params = $page['params'] ?? [];
                        @endphp
                        <a class="mockup-page-card" href="{{ route($page['route'], $params) }}">
                            <span class="mockup-page-check"><i class="bi bi-circle"></i></span>
                            <span>
                                <strong>{{ $page['title'] }}</strong>
                                <small>{{ str_replace('mockup.', '', $page['route']) }}</small>
                            </span>
                            <i class="bi bi-arrow-up-right ms-auto"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection
