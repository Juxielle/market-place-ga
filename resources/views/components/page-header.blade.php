@props(['eyebrow' => null, 'title', 'description' => null])

<header class="mb-6 flex flex-wrap items-start justify-between gap-4 sm:mb-7">
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="market-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-market-ink sm:text-3xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-2xl text-sm leading-6 text-market-muted">{{ $description }}</p>
        @endif
        @if (! $slot->isEmpty())
            <div class="mt-3">{{ $slot }}</div>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
