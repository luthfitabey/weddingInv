@props(['label', 'name', 'type' => 'text', 'placeholder' => '', 'value' => '', 'help' => null])
<div class="form-field">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        placeholder="{{ $placeholder }}"
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'form-control']) }}
    >
    @if($help)<small class="form-text">{{ $help }}</small>@endif
    @error($name)<small class="form-text text-danger">{{ $message }}</small>@enderror
</div>
