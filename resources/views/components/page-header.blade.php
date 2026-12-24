@props(['eyebrow' => null, 'title', 'description' => null])

<header class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="market-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-market-ink sm:text-3xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 max-w-3xl text-sm leading-5 text-market-muted">{{ $description }}</p>
        @endif
        @if (! $slot->isEmpty())
            <div class="mt-2">{{ $slot }}</div>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
