@php
    $heading = $category?->name ?? 'Toutes les annonces';
    $pageQuery = $listings->currentPage() > 1 ? ['page' => $listings->currentPage()] : [];
    $categoryNames = $groups->mapWithKeys(fn ($group) => [$group->slug => $group->name])
        ->merge($groups->flatMap(fn ($group) => $group->children)->pluck('name', 'slug'));
    $communeNames = $communes->pluck('name', 'slug')
        ->merge($communes->flatMap(fn ($town) => $town->children)->pluck('name', 'slug'));
    $query = array_filter($filters, fn ($value) => filled($value));
    $selectedGroup = $groups->firstWhere('slug', $filters['category'] ?? null);
    $children = $selectedGroup?->children ?? $children;
    $heading = $categoryNames[$filters['category'] ?? ''] ?? $heading;
    $dependentFilters = ['category' => ['category', 'attributes'], 'commune' => ['commune', 'district']];
    $chips = [];
    if (filled($filters['q'] ?? null)) {
        $chips[] = ['label' => '« '.$filters['q'].' »', 'key' => 'q'];
    }
    if (filled($filters['category'] ?? null)) {
        $chips[] = ['label' => $categoryNames[$filters['category']] ?? $filters['category'], 'key' => 'category'];
    }
    if (filled($filters['commune'] ?? null)) {
        $chips[] = ['label' => $communeNames[$filters['commune']] ?? $filters['commune'], 'key' => 'commune'];
    }
    if (filled($filters['district'] ?? null)) {
        $chips[] = ['label' => $communeNames[$filters['district']] ?? $filters['district'], 'key' => 'district'];
    }
    if (filled($filters['transaction'] ?? null)) {
        $chips[] = ['label' => \App\Models\Listing::TYPES[$filters['transaction']] ?? $filters['transaction'], 'key' => 'transaction'];
    }
    if (filled($filters['min_price'] ?? null)) {
        $chips[] = ['label' => 'Dès '.number_format((int) $filters['min_price'], 0, ',', ' ').' FCFA', 'key' => 'min_price'];
    }
    if (filled($filters['max_price'] ?? null)) {
        $chips[] = ['label' => 'Jusqu’à '.number_format((int) $filters['max_price'], 0, ',', ' ').' FCFA', 'key' => 'max_price'];
    }
@endphp
<x-layout :title="$heading"
    :canonical="$category ? route('catalog.category', ['category' => $category->slug] + $pageQuery) : route('catalog.index', $pageQuery)"
    :noindex="count(request()->except('page')) > 0 || ($listings->currentPage() > 1 && $listings->isEmpty())"
    :description="'Consultez les annonces au Gabon. '.$heading.' : immobilier, véhicules, produits, services et équipements.'">
    <nav aria-label="Fil d’Ariane" class="mb-2 flex flex-wrap items-center gap-2 text-sm text-market-muted">
        <a class="hover:text-market-green hover:underline" href="{{ route('home') }}">Accueil</a>
        <span aria-hidden="true">/</span>
        @if ($category?->parent)
            <a class="hover:text-market-green hover:underline" href="{{ route('catalog.category', $category->parent->slug) }}">{{ $category->parent->name }}</a>
            <span aria-hidden="true">/</span>
        @elseif ($category)
            <a class="hover:text-market-green hover:underline" href="{{ route('catalog.index') }}">Annonces</a>
            <span aria-hidden="true">/</span>
        @endif
        <span class="font-semibold text-market-ink">{{ $heading }}</span>
    </nav>

    <header class="flex flex-col gap-2 border-b border-market-line pb-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="market-eyebrow hidden sm:block">Catalogue local</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">{{ $heading }}</h1>
            <p class="mt-1.5 text-sm text-market-muted">
                <span class="font-bold text-market-ink">{{ number_format($listings->total(), 0, ',', ' ') }}</span>
                {{ $listings->total() === 1 ? 'annonce disponible' : 'annonces disponibles' }}
                @if (filled($filters['q'] ?? null)) · pour « {{ $filters['q'] }} » @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach (['rental' => 'À louer', 'sale' => 'À vendre', 'service' => 'Services'] as $value => $label)
                <a href="{{ route('catalog.index', array_replace($query, ['transaction' => $value, 'page' => null])) }}"
                    @class(['market-chip', 'market-chip-active' => ($filters['transaction'] ?? null) === $value])>{{ $label }}</a>
            @endforeach
        </div>
    </header>

    @if ($children->isNotEmpty())
        <ul class="hide-scrollbar mt-2 flex gap-2 overflow-x-auto pb-1">
            @foreach ($children as $child)
                <li><a href="{{ route('catalog.index', array_replace($query, ['category' => $child->slug, 'attributes' => null])) }}" class="market-chip whitespace-nowrap">{{ $child->name }}</a></li>
            @endforeach
        </ul>
    @endif

    <div x-data="{ open: false }" @keydown.escape.window="open = false" x-effect="document.body.style.overflow = open ? 'hidden' : ''" class="mt-3">
        <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-40 bg-market-ink/45 backdrop-blur-sm lg:hidden"></div>

        <div class="lg:grid lg:grid-cols-[17rem_minmax(0,1fr)] lg:items-start lg:gap-4">
            <aside x-bind:class="open ? 'fixed inset-x-0 bottom-0 z-50 max-h-[88vh] overflow-y-auto rounded-t-[1.75rem] bg-white pb-0 shadow-2xl lg:static lg:z-auto lg:max-h-none lg:overflow-visible lg:rounded-none lg:bg-transparent lg:p-0 lg:shadow-none' : 'hidden lg:block'"
                aria-label="Filtres de recherche">
                <div class="lg:sticky lg:top-20">
                    <div class="mb-1 flex items-center justify-between px-5 pt-4 lg:hidden">
                        <h2 class="text-lg font-bold">Filtres et tri</h2>
                        <button type="button" @click="open = false" class="grid size-9 place-items-center rounded-full bg-market-paper" aria-label="Fermer les filtres">
                            <x-icon name="x" class="size-5" />
                        </button>
                    </div>
                    <div class="lg:rounded-3xl lg:border lg:border-market-line lg:bg-white lg:shadow-sm">
                        @include('catalog.filters')
                    </div>
                </div>
            </aside>

            <div class="min-w-0">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <button type="button" @click="open = true" class="market-chip lg:hidden">
                        <x-icon name="sliders" class="size-4" /> Filtres
                        @if (count($chips))<span class="grid size-5 place-items-center rounded-full bg-market-green text-[0.65rem] font-bold text-white">{{ count($chips) }}</span>@endif
                    </button>
                    <p class="hidden text-sm text-market-muted sm:block lg:hidden">{{ number_format($listings->total(), 0, ',', ' ') }} résultats</p>

                    @if (count($chips))
                        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
                            @foreach ($chips as $chip)
                                <a href="{{ route('catalog.index', \Illuminate\Support\Arr::except($query, $dependentFilters[$chip['key']] ?? [$chip['key']])) }}" class="inline-flex items-center gap-1.5 rounded-full bg-market-green/10 px-3 py-1.5 text-xs font-semibold text-market-green hover:bg-market-green/15">
                                    {{ $chip['label'] }}
                                    <x-icon name="x" class="size-3.5" />
                                    <span class="sr-only">Retirer ce filtre</span>
                                </a>
                            @endforeach
                            <a href="{{ route('catalog.index') }}" class="rounded-full px-2 py-1.5 text-xs font-semibold text-market-muted underline underline-offset-2 hover:text-market-green">Tout effacer</a>
                        </div>
                    @endif

                    <form method="get" action="{{ route('catalog.index') }}" class="ml-auto flex items-center gap-2">
                        @foreach (\Illuminate\Support\Arr::except($query, ['sort', 'page']) as $name => $value)
                            @if (is_array($value))
                                @foreach ($value as $key => $nested)
                                    <input type="hidden" name="{{ $name }}[{{ $key }}]" value="{{ $nested }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <label for="sort" class="hidden text-xs font-semibold text-market-muted sm:block">Trier</label>
                        <select id="sort" name="sort" onchange="this.form.submit()" class="market-input w-auto py-2 text-xs font-semibold">
                            <option value="">Plus récentes</option>
                            @foreach (['relevance' => 'Pertinence', 'price_asc' => 'Prix croissant', 'price_desc' => 'Prix décroissant'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['sort'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4 md:grid-cols-3 xl:grid-cols-4">
                    @forelse ($listings as $listing)
                        <x-listing-card :listing="$listing" />
                    @empty
                        <div class="col-span-full rounded-3xl border border-dashed border-market-line bg-white p-8 text-center sm:p-12">
                            <span class="mx-auto grid size-12 place-items-center rounded-full bg-market-paper text-market-green"><x-icon name="search" class="size-6" /></span>
                            <h2 class="mt-4 text-lg font-bold">Aucune annonce ne correspond</h2>
                            @if (filled($filters['category'] ?? null) && filled($filters['transaction'] ?? null))
                                <p class="mx-auto mt-2 max-w-md text-sm text-market-muted">Aucun résultat pour cette catégorie avec les critères sélectionnés. Vous pouvez retirer le type de transaction et conserver les autres filtres.</p>
                                <a href="{{ route('catalog.index', \Illuminate\Support\Arr::except($query, 'transaction')) }}" class="market-action mt-5">Voir tous les types d’annonces</a>
                            @else
                                <p class="mx-auto mt-2 max-w-md text-sm text-market-muted">Essayez d’élargir la zone ou le budget, ou utilisez moins de mots-clés.</p>
                                <a href="{{ route('catalog.index') }}" class="market-action mt-5">Réinitialiser les filtres</a>
                            @endif
                        </div>
                    @endforelse
                </div>
                <div class="mt-8">{{ $listings->links() }}</div>
            </div>
        </div>
    </div>
</x-layout>
