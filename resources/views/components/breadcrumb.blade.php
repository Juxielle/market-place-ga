@props(['items'])

<nav aria-label="Fil d’Ariane" class="mb-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-market-muted">
    @foreach ($items as $item)
        @if (! $loop->last && ! empty($item['url']))
            <a href="{{ $item['url'] }}" class="font-semibold text-market-green hover:underline">{{ $item['label'] }}</a>
            <span aria-hidden="true" class="text-market-line">/</span>
        @else
            <span @if ($loop->last) aria-current="page" @endif class="min-w-0 truncate">{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
