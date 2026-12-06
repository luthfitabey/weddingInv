@props(['title', 'subtitle' => null, 'eyebrow' => null, 'headingLevel' => 1])
<header class="page-header">
    @if($eyebrow)<div class="eyebrow">{{ $eyebrow }}</div>@endif
    @if($headingLevel === 2)
        <h2>{{ $title }}</h2>
    @else
        <h1>{{ $title }}</h1>
    @endif
    @if($subtitle)<p>{{ $subtitle }}</p>@endif
</header>
