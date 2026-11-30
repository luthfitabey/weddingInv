@props(['title', 'subtitle' => null, 'eyebrow' => null])
<header class="page-header">
    @if($eyebrow)<div class="eyebrow">{{ $eyebrow }}</div>@endif
    <h1>{{ $title }}</h1>
    @if($subtitle)<p>{{ $subtitle }}</p>@endif
</header>
