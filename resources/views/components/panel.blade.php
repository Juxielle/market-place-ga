@props(['title' => null, 'description' => null, 'padding' => 'p-3 sm:p-4'])
@php($flush = str_contains($padding, 'p-0'))

<section {{ $attributes->class(['market-card', $padding]) }}>
    @if ($title)
        <div @class([
            'mb-3 flex flex-wrap items-start justify-between gap-3',
            'px-3 pt-3 sm:px-4 sm:pt-4' => $flush,
        ])>
            <div>
                <h2 class="text-lg font-bold tracking-tight text-market-ink">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-1 text-sm leading-6 text-market-muted">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    {{ $slot }}
</section>
