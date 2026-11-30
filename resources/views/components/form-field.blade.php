@props(['label', 'name', 'type' => 'text', 'placeholder' => '', 'value' => '', 'help' => null])
<div class="form-field">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'form-control']) }}
    >
    @if($help)<small class="form-text">{{ $help }}</small>@endif
</div>
