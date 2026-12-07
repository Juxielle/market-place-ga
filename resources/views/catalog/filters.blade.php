<form method="get" action="{{ route('catalog.index') }}" class="grid gap-4 px-5 pb-5"
    x-data="{ commune: @js($filters['commune'] ?? ''), category: @js($filters['category'] ?? '') }">
    @if ($errors->any())
        <ul role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-900">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <x-field name="q" type="search" label="Mots-clés" :value="$filters['q'] ?? null" maxlength="100" placeholder="Ex. appartement, perceuse" />
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
        <label class="grid gap-1.5 text-sm font-medium">Catégorie
            <select name="category" x-model="category" class="rounded-lg border border-stone-400 bg-white px-3 py-2.5">
                <option value="">Toutes les catégories</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->slug }}" @selected(($filters['category'] ?? '') === $group->slug)>{{ $group->name }}</option>
                    @foreach ($group->children as $child)
                        <option value="{{ $child->slug }}" @selected(($filters['category'] ?? '') === $child->slug)>— {{ $child->name }}</option>
                    @endforeach
                @endforeach
            </select>
        </label>
        <label class="grid gap-1.5 text-sm font-medium">Commune
            <select name="commune" x-model="commune" class="rounded-lg border border-stone-400 bg-white px-3 py-2.5">
                <option value="">Toutes les communes</option>
                @foreach ($communes as $town)
                    <option value="{{ $town->slug }}" @selected(($filters['commune'] ?? '') === $town->slug)>{{ $town->name }}</option>
                @endforeach
            </select>
        </label>
        @foreach ($communes as $town)
            @if ($town->children->isNotEmpty())
                <label x-show="commune === @js($town->slug)" @if (($filters['commune'] ?? '') !== $town->slug) style="display:none" @endif class="grid gap-1.5 text-sm font-medium">Quartier
                    <select name="district" x-bind:disabled="commune !== @js($town->slug)" @disabled(($filters['commune'] ?? '') !== $town->slug) class="rounded-lg border border-stone-400 bg-white px-3 py-2.5">
                        <option value="">Tous les quartiers</option>
                        @foreach ($town->children as $district)
                            <option value="{{ $district->slug }}" @selected(($filters['district'] ?? '') === $district->slug)>{{ $district->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
        @endforeach
        <label class="grid gap-1.5 text-sm font-medium">Transaction
            <select name="transaction" class="rounded-lg border border-stone-400 bg-white px-3 py-2.5">
                <option value="">Tous les types</option>
                @foreach (\App\Models\Listing::TYPES as $type => $label)
                    @if ($type !== 'free' || config('marketplace.free_offers'))
                        <option value="{{ $type }}" @selected(($filters['transaction'] ?? '') === $type)>{{ $label }}</option>
                    @endif
                @endforeach
            </select>
        </label>
        <x-field name="min_price" label="Prix minimum (FCFA)" type="number" :value="$filters['min_price'] ?? null" min="0" max="999999999999" />
        <x-field name="max_price" label="Prix maximum (FCFA)" type="number" :value="$filters['max_price'] ?? null" min="0" max="999999999999" />
        <label class="grid gap-1.5 text-sm font-medium">Trier par
            <select name="sort" class="rounded-lg border border-stone-400 bg-white px-3 py-2.5">
                <option value="">Automatique</option>
                @foreach (['recent' => 'Plus récentes', 'relevance' => 'Pertinence', 'price_asc' => 'Prix croissant', 'price_desc' => 'Prix décroissant'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>
    @foreach ($groups->flatMap->children as $child)
        @if ($child->definitions->isNotEmpty())
            <fieldset x-show="category === @js($child->slug)" x-bind:disabled="category !== @js($child->slug)"
                @if (($filters['category'] ?? '') !== $child->slug) style="display:none" @endif
                @disabled(($filters['category'] ?? '') !== $child->slug) class="grid gap-3 rounded-lg bg-stone-100 p-3">
                <legend class="text-sm font-medium">{{ $child->name }}</legend>
                @foreach ($child->definitions as $definition)
                    <label class="grid gap-1 text-sm">{{ $definition->label }}
                        @if ($definition->type === 'choice')
                            <select class="rounded-lg border border-stone-400 bg-white p-2" name="attributes[{{ $definition->code }}]">
                                <option value="">Toutes les valeurs</option>
                                @foreach ($definition->options ?? [] as $option)
                                    <option @selected(($filters['attributes'][$definition->code] ?? '') === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        @else
                            <input class="rounded-lg border border-stone-400 bg-white p-2" name="attributes[{{ $definition->code }}]" type="{{ $definition->type === 'integer' ? 'number' : 'text' }}" value="{{ $filters['attributes'][$definition->code] ?? '' }}">
                        @endif
                    </label>
                @endforeach
            </fieldset>
        @endif
    @endforeach
    <div class="flex flex-wrap items-center gap-4">
        <x-button>Rechercher</x-button>
        <a class="text-sm underline" href="{{ route('catalog.index') }}">Réinitialiser</a>
    </div>
</form>
