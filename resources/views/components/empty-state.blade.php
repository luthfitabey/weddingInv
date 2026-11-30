@props(['title' => 'Belum ada data', 'message' => 'Konten akan muncul di sini.', 'icon' => 'bi-inbox'])
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <i class="bi {{ $icon }}"></i>
    <h3>{{ $title }}</h3>
    <p>{{ $message }}</p>
</div>
