@props(['name', 'label', 'type' => 'text'])
@php($fieldValue = old($name, $attributes->get('value')))
<div class="grid gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ is_scalar($fieldValue) ? $fieldValue : '' }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->except('value')->class('w-full rounded-lg border border-stone-400 bg-white px-3 py-2.5 focus:border-emerald-800 focus:outline-emerald-800') }}>
    @error($name)<p id="{{ $name }}-error" class="text-sm text-red-800">{{ $message }}</p>@enderror
</div>
