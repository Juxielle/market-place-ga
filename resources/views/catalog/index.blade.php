@php($heading = $category?->name ?? 'Toutes les annonces')
@php($pageQuery = $listings->currentPage() > 1 ? ['page' => $listings->currentPage()] : [])
<x-layout :title="$heading"
    :canonical="$category ? route('catalog.category', ['category' => $category->slug] + $pageQuery) : route('catalog.index', $pageQuery)"
    :noindex="count(request()->except('page')) > 0 || ($listings->currentPage() > 1 && $listings->isEmpty())"
    :description="'Consultez les annonces au Gabon. '.$heading.'.'">
    <nav aria-label="Fil d’Ariane" class="mb-4 flex flex-wrap gap-2 text-sm text-stone-600">
        <a class="underline underline-offset-2" href="{{ route('home') }}">Accueil</a>
        @if ($category)
            <span aria-hidden="true">/</span><a class="underline underline-offset-2" href="{{ route('catalog.index') }}">Annonces</a>
        @endif
        @if ($category?->parent)
            <span aria-hidden="true">/</span><a class="underline underline-offset-2" href="{{ route('catalog.category', $category->parent->slug) }}">{{ $category->parent->name }}</a>
        @endif
    </nav>
    <section class="rounded-2xl bg-market-green px-5 py-6 text-white sm:px-8 sm:py-8">
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $heading }}</h1>
        <p class="mt-2 text-sm text-emerald-50/90">{{ number_format($listings->total(), 0, ',', ' ') }} {{ $listings->total() === 1 ? 'annonce disponible' : 'annonces disponibles' }}</p>
        @unless (isset($filters))
            <a href="{{ route('catalog.index', ['category' => $category->slug]) }}" class="mt-4 inline-block rounded-lg bg-market-gold px-4 py-2 text-sm font-semibold text-market-ink hover:bg-amber-200">Filtrer ces annonces</a>
        @endunless
    </section>
    @if ($children->isNotEmpty())
        <ul class="mt-5 flex flex-wrap gap-2">
            @foreach ($children as $child)
                <li><a href="{{ route('catalog.category', $child->slug) }}" class="inline-block rounded-full border border-stone-300 bg-white px-4 py-2 text-sm font-semibold hover:border-market-green">{{ $child->name }}</a></li>
            @endforeach
        </ul>
    @endif
    <div @class(['mt-6', 'lg:grid lg:grid-cols-[18rem_minmax(0,1fr)] lg:items-start lg:gap-6' => isset($filters)])>
        @if (isset($filters))
            <aside class="mb-5 lg:mb-0">
                <details open class="group rounded-2xl border border-stone-200 bg-white">
                    <summary class="cursor-pointer px-5 pt-4 pb-3 font-semibold text-market-green">Recherche et filtres</summary>
                    @include('catalog.filters')
                </details>
            </aside>
        @endif
        <div class="min-w-0">
            <div @class(['grid grid-cols-2 gap-3 sm:gap-5', 'xl:grid-cols-3' => isset($filters), 'lg:grid-cols-4' => ! isset($filters)])>
                @forelse ($listings as $listing)
                    <x-listing-card :listing="$listing" />
                @empty
                    <p class="col-span-full rounded-xl border border-stone-200 bg-white p-5">Aucune annonce disponible ici pour le moment.</p>
                @endforelse
            </div>
            <div class="mt-7">{{ $listings->links() }}</div>
        </div>
    </div>
</x-layout>
