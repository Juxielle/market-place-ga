<form method="get" action="{{ route('catalog.index') }}" class="grid gap-3 px-4 py-3"
    x-data="{ transaction: @js($filters['transaction'] ?? ''), commune: @js($filters['commune'] ?? ''), category: @js($filters['category'] ?? '') }">
    @if ($errors->any())
        <ul role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-900">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    <x-field name="q" type="search" label="Mots-clés" :value="$filters['q'] ?? null" maxlength="100" placeholder="Ex. appartement, perceuse" />

    <fieldset class="grid gap-1.5">
        <legend class="text-xs font-bold tracking-[0.08em] text-market-muted uppercase">Transaction</legend>
        <div class="grid grid-cols-2 gap-1.5">
            <label class="cursor-pointer">
                <input type="radio" x-model="transaction" name="transaction" value="" class="peer sr-only" @checked(! filled($filters['transaction'] ?? null))>
                <span class="flex min-h-9 items-center justify-center rounded-full border border-market-line px-2 text-xs font-semibold transition peer-checked:border-market-green peer-checked:bg-market-green peer-checked:text-white hover:border-market-green/40">Tous</span>
            </label>
            @foreach (\App\Models\Listing::TYPES as $type => $label)
                @if ($type !== 'free' || config('marketplace.free_offers'))
                    <label class="cursor-pointer">
                        <input type="radio" x-model="transaction" name="transaction" value="{{ $type }}" class="peer sr-only" @checked(($filters['transaction'] ?? '') === $type)>
                        <span class="flex min-h-9 items-center justify-center rounded-full border border-market-line px-2 text-xs font-semibold transition peer-checked:border-market-green peer-checked:bg-market-green peer-checked:text-white hover:border-market-green/40">{{ $label }}</span>
                    </label>
                @endif
            @endforeach
        </div>
    </fieldset>

    <details open class="group border-t border-market-line pt-3">
        <summary class="flex cursor-pointer list-none items-center justify-between py-1 text-sm font-bold">
            Localisation <x-icon name="chevron-down" class="size-4 text-market-muted transition group-open:rotate-180" />
        </summary>
        <div class="mt-2 grid gap-3">
            <label class="grid gap-1.5 text-sm font-medium">Commune
                <select name="commune" x-model="commune" class="market-input">
                    <option value="">Toutes les communes</option>
                    @foreach ($communes as $town)
                        <option value="{{ $town->slug }}" @selected(($filters['commune'] ?? '') === $town->slug)>{{ $town->name }}</option>
                    @endforeach
                </select>
            </label>
            @foreach ($communes as $town)
                @if ($town->children->isNotEmpty())
                    <label x-show="commune === @js($town->slug)" @if (($filters['commune'] ?? '') !== $town->slug) style="display:none" @endif class="grid gap-1.5 text-sm font-medium">Quartier
                        <select name="district" x-bind:disabled="commune !== @js($town->slug)" @disabled(($filters['commune'] ?? '') !== $town->slug) class="market-input">
                            <option value="">Tous les quartiers</option>
                            @foreach ($town->children as $district)
                                <option value="{{ $district->slug }}" @selected(($filters['district'] ?? '') === $district->slug)>{{ $district->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            @endforeach
        </div>
    </details>

    <details open class="group border-t border-market-line pt-3">
        <summary class="flex cursor-pointer list-none items-center justify-between py-1 text-sm font-bold">
            Catégorie <x-icon name="chevron-down" class="size-4 text-market-muted transition group-open:rotate-180" />
        </summary>
        <div class="mt-2">
            <label class="grid gap-1.5 text-sm font-medium"><span class="sr-only">Catégorie</span>
                <select name="category" x-model="category" class="market-input">
                    <option value="">Toutes les catégories</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->slug }}" @selected(($filters['category'] ?? '') === $group->slug)>{{ $group->name }}</option>
                        @foreach ($group->children as $child)
                            <option value="{{ $child->slug }}" @selected(($filters['category'] ?? '') === $child->slug)>— {{ $child->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </label>
        </div>
    </details>

    <details open class="group border-t border-market-line pt-3">
        <summary class="flex cursor-pointer list-none items-center justify-between py-1 text-sm font-bold">
            Budget <x-icon name="chevron-down" class="size-4 text-market-muted transition group-open:rotate-180" />
        </summary>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <label class="grid gap-1 text-xs font-semibold text-market-muted">Minimum
                <input name="min_price" type="number" min="0" max="999999999999" value="{{ $filters['min_price'] ?? '' }}" placeholder="0" class="market-input">
            </label>
            <label class="grid gap-1 text-xs font-semibold text-market-muted">Maximum
                <input name="max_price" type="number" min="0" max="999999999999" value="{{ $filters['max_price'] ?? '' }}" placeholder="Sans limite" class="market-input">
            </label>
            <p class="col-span-2 text-[0.7rem] text-market-muted">Montants en FCFA.</p>
        </div>
    </details>

    @foreach ($groups as $parentGroup)
        @foreach ($parentGroup->children as $child)
            @php
                $codes = null;
                $restricted = [];
                foreach (['', ...array_keys(\App\Models\Listing::TYPES)] as $transaction) {
                    $profile = \App\Models\ListingDetails::filterProfile($child->slug, $parentGroup->slug, $transaction);
                    if ($profile) {
                        $restricted[] = $transaction;
                        $codes = \App\Models\ListingDetails::codes($profile, $child->slug === 'electronique');
                    }
                }
            @endphp
            @if ($child->definitions->isNotEmpty())
                <fieldset x-data="{ kind: @js($filters['attributes']['type_produit'] ?? ''),
                    disabledFor(code, transactions) {
                        return transactions.includes(this.transaction)
                            || (@js($child->slug === 'electronique') && @js($restricted).includes(this.transaction)
                                && @js(\App\Models\ListingDetails::TECH_FIELDS).includes(code) && !!this.kind
                                && !@js(\App\Models\ListingDetails::TECH).includes(this.kind))
                    } }"
                    x-show="category === @js($child->slug) @if ($restricted && ! $codes) && !@js($restricted).includes(transaction) @endif" x-bind:disabled="category !== @js($child->slug)"
                    @if (($filters['category'] ?? '') !== $child->slug) style="display:none" @endif
                    @disabled(($filters['category'] ?? '') !== $child->slug)
                    class="grid gap-3 rounded-2xl border border-market-line bg-market-paper p-3">
                    <legend class="px-1 text-xs font-bold tracking-[0.08em] text-market-muted uppercase">{{ $child->name }}</legend>
                    @foreach ($child->definitions as $definition)
                        @php($hiddenFor = $restricted && ! in_array($definition->code, $codes, true) ? $restricted : [])
                        <label x-show="!disabledFor(@js($definition->code), @js($hiddenFor))" class="grid gap-1 text-sm">{{ $definition->label }}
                            @if ($definition->type === 'choice')
                                <select x-bind:disabled="disabledFor(@js($definition->code), @js($hiddenFor))" class="market-input" name="attributes[{{ $definition->code }}]">
                                    <option value="">Toutes les valeurs</option>
                                    @foreach ($definition->options ?? [] as $option)
                                        <option @selected(($filters['attributes'][$definition->code] ?? '') === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input @if ($definition->code === 'type_produit') x-model="kind" @endif x-bind:disabled="disabledFor(@js($definition->code), @js($hiddenFor))" class="market-input" name="attributes[{{ $definition->code }}]" type="{{ $definition->type === 'integer' ? 'number' : 'text' }}" value="{{ $filters['attributes'][$definition->code] ?? '' }}">
                            @endif
                        </label>
                    @endforeach
                </fieldset>
            @endif
        @endforeach
    @endforeach

    @isset($filters['sort'])
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
    @endisset

    <div class="sticky bottom-0 z-10 -mx-5 flex flex-wrap items-center gap-3 border-t border-market-line bg-white px-5 py-3 lg:static lg:mx-0 lg:border-0 lg:px-0 lg:py-0">
        <x-button>Rechercher</x-button>
        <a class="text-sm font-semibold text-market-muted underline underline-offset-2 hover:text-market-green" href="{{ route('catalog.index') }}">Réinitialiser</a>
        <button type="button" @click="open = false" class="ml-auto text-sm font-semibold text-market-green underline lg:hidden">Fermer</button>
    </div>
</form>
