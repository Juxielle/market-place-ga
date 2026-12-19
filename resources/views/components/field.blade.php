@props(['name', 'label', 'type' => 'text', 'wide' => false])
@php($fieldValue = old($name, $attributes->get('value')))
<div @class(['grid gap-1', 'field-wide' => $wide])>
    <label for="{{ $name }}" class="text-sm font-semibold text-market-ink">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ is_scalar($fieldValue) ? $fieldValue : '' }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->except('value')->class('market-input') }}>
    @error($name)<p id="{{ $name }}-error" class="text-sm text-red-800">{{ $message }}</p>@enderror
</div>
