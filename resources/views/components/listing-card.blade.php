@props(['listing'])
@php
    $demoPrefix = '[Démo] ';
    $isDemo = str_starts_with($listing->title, $demoPrefix);
    $displayTitle = $isDemo ? substr($listing->title, strlen($demoPrefix)) : $listing->title;
@endphp
<article class="group min-w-0 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-[0_2px_8px_#1a2a2010] transition hover:-translate-y-0.5 hover:border-market-green/35 hover:shadow-[0_10px_24px_#1a2a2015]">
    <a href="{{ route('catalog.show', $listing->reference) }}" class="block h-full focus-visible:outline-offset-[-3px]">
        @if ($listing->cover)
            <div class="relative aspect-[4/3] overflow-hidden bg-stone-100">
                <img class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]" loading="lazy" decoding="async"
                    src="{{ route('catalog.photo', [$listing->reference, $listing->cover->reference, 'thumb']) }}" alt="">
                @if ($isDemo)
                    <span class="absolute top-2 left-2 rounded-md bg-white/95 px-2 py-1 text-[0.67rem] font-bold text-market-green sm:top-3 sm:left-3">Exemple</span>
                @endif
            </div>
        @endif
        <div class="px-3 py-3.5 sm:px-4 sm:py-4">
            <p class="text-xs font-semibold text-market-green">{{ $listing->category->name }} <span aria-hidden="true">·</span> {{ \App\Models\Listing::TYPES[$listing->transaction_type] }}</p>
            <h2 class="mt-1 line-clamp-2 text-base leading-snug font-bold tracking-tight sm:text-lg">{{ $displayTitle }}</h2>
            @if ($isDemo && ! $listing->cover)
                <p class="mt-1 text-xs font-semibold text-market-green">Exemple</p>
            @endif
            <p class="mt-2 text-sm font-extrabold text-market-ink sm:text-base">{{ $listing->priceLabel() }}</p>
            <p class="mt-1 truncate text-xs text-stone-600 sm:text-sm">{{ $listing->location->displayName() }}</p>
        </div>
    </a>
</article>
