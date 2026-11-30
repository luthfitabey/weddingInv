@props(['value', 'label', 'icon' => 'bi-bar-chart'])
<article class="stat-card">
    <div class="stat-icon"><i class="bi {{ $icon }}"></i></div>
    <strong>{{ $value }}</strong>
    <span>{{ $label }}</span>
</article>
