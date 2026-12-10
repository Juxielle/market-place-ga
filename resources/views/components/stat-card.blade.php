@props(['label', 'value', 'icon' => 'chart', 'tone' => 'default'])

@php
    $tones = [
        'default' => 'bg-market-paper text-market-green',
        'gold' => 'bg-market-gold/40 text-market-ink',
        'alert' => 'bg-amber-50 text-amber-900',
    ];
@endphp

<div class="market-card p-4 sm:p-5">
    <div class="flex items-start justify-between gap-3">
        <p class="market-label">{{ $label }}</p>
        <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['default'] }}">
            <x-icon :name="$icon" class="size-4" />
        </span>
    </div>
    <p class="mt-3 text-2xl font-bold tracking-tight text-market-ink">{{ $value }}</p>
</div>
