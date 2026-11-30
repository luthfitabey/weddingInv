@props(['status', 'tone' => 'neutral'])
<span {{ $attributes->merge(['class' => 'status-badge status-'.$tone]) }}>
    {{ $status }}
</span>
