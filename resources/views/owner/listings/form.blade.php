@php
    use App\Models\ListingDetails;

    $profiles = [];
    foreach ($categoryGroups as $group) {
        foreach ($group->children as $child) {
            foreach (array_keys(\App\Models\Listing::TYPES) as $transaction) {
                $profile = ListingDetails::profile($child->slug, $group->slug, $transaction);
                if ($profile) {
                    $profiles[$child->id][$transaction] = $profile;
                }
            }
        }
    }
    $prices = ListingDetails::PRICES;
    $communeIds = $communes->pluck('id')->map(fn ($id) => (string) $id);
    $selectedLocation = old('location_id', $listing->location_id);
    $electronics = $categoryGroups->flatMap->children->firstWhere('slug', 'electronique');
    $productId = $electronics?->definitions->firstWhere('code', 'type_produit')?->id;
    $title = $collecting ? 'Saisir une annonce collectée' : ($listing->exists ? 'Modifier l’annonce' : 'Déposer une annonce');
    $currentValues = $listing->exists ? $listing->values->pluck('value', 'category_attribute_id') : collect();
    $selectedCategory = old('category_id', $listing->category_id);
    $selectedType = old('transaction_type', $listing->transaction_type ?? 'sale');
    $houseCategory = $categoryGroups->flatMap->children->firstWhere('slug', \App\Models\HouseRental::CATEGORY)?->id;
    $productType = old('attributes.'.$productId, $currentValues->get($productId, ''));
    $selectedProfile = $profiles[(int) $selectedCategory][is_string($selectedType) ? $selectedType : ''] ?? null;
@endphp
<x-layout :title="$title">
    <div class="mx-auto max-w-4xl">
        <x-breadcrumb :items="[
            ['label' => $collecting ? 'Collecte' : 'Mes annonces', 'url' => $collecting ? route('collection.index') : route('owner.listings.index')],
            ['label' => $title],
        ]" />

        <x-page-header eyebrow="{{ $collecting ? 'Collecte' : 'Espace personnel' }}" :title="$title" description="Renseignez les informations visibles par les acheteurs et les visiteurs." />

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="post" enctype="multipart/form-data"
            action="{{ $listing->exists ? route('owner.listings.update', $listing->reference) : route($collecting ? 'collection.store' : 'owner.listings.store') }}"
            class="grid gap-5"
            x-data="{ category: @js(is_scalar($selectedCategory) ? (string) $selectedCategory : ''), type: @js(is_scalar($selectedType) ? $selectedType : ''),
                locality: @js(is_scalar($selectedLocation) ? (string) $selectedLocation : ''),
                get needsDistrict() { return @js($communeIds).includes(this.locality) },
                profiles: @js($profiles), prices: @js($prices),
                productType: @js(is_string($productType) ? $productType : ''),
                get profile() { return this.profiles[this.category]?.[this.type] || '' },
                get technical() { return this.category === @js((string) $electronics?->id) && @js(ListingDetails::TECH).some(name => name.toLowerCase() === this.productType.trim().toLowerCase()) }
            }">
            @csrf
            @if ($listing->exists) @method('PATCH') @endif

            <x-panel title="Informations générales">
                <div class="grid gap-4">
                    @if ($collecting)
                        <div class="grid gap-4 rounded-xl border border-market-line bg-market-paper/50 p-4 sm:grid-cols-2">
                            <label class="grid gap-1.5 text-sm font-semibold">Source
                                <select name="source" required class="market-input">
                                    @foreach (\App\Models\CollectionRecord::SOURCES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('source') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <x-field name="owner_name" label="Nom du propriétaire (privé)" required maxlength="150" />
                            <div class="sm:col-span-2">
                                <x-field name="owner_contact" label="Coordonnées du propriétaire (privées)" required maxlength="200" />
                            </div>
                        </div>
                    @endif

                    <x-field name="title" label="Titre ou libellé" :value="$listing->title" required maxlength="120" />

                    <div class="grid gap-1.5">
                        <label for="description" class="text-sm font-semibold text-market-ink">Description</label>
                        <textarea id="description" name="description" rows="6" maxlength="10000" required class="market-input">{{ old('description', $listing->description) }}</textarea>
                    </div>

                    <div class="grid gap-1.5">
                        <label for="category_id" class="text-sm font-semibold text-market-ink">Sous-catégorie</label>
                        <select id="category_id" name="category_id" x-model="category" required class="market-input">
                            <option value="">Choisir une sous-catégorie</option>
                            @foreach ($categoryGroups as $group)
                                <optgroup label="{{ $group->name }}">
                                    @foreach ($group->children as $child)
                                        <option value="{{ $child->id }}" @selected($selectedCategory == $child->id)>{{ $child->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-1.5">
                        <label for="transaction_type" class="text-sm font-semibold text-market-ink">Type de transaction</label>
                        <select id="transaction_type" name="transaction_type" x-model="type" required class="market-input">
                            @foreach (\App\Models\Listing::TYPES as $type => $label)
                                @if ($type !== 'free' || config('marketplace.free_offers'))
                                    <option value="{{ $type }}" @selected(old('transaction_type', $listing->transaction_type) === $type)>{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
            </x-panel>

            @foreach ($categoryGroups->flatMap->children as $child)
                @if ($child->definitions->isNotEmpty())
                    <fieldset x-show="category === '{{ $child->id }}'" x-bind:disabled="category !== '{{ $child->id }}'" @class(['market-card grid gap-4 p-5 sm:p-6', 'sm:grid-cols-2' => $child->id === $houseCategory])>
                        <legend class="px-1 text-lg font-bold tracking-tight">Caractéristiques · {{ $child->name }}</legend>
                        @foreach ($child->definitions as $definition)
                            @php($value = old('attributes.'.$definition->id, $currentValues->get($definition->id)))
                            <label class="grid min-w-0 gap-1.5 text-sm font-semibold" for="attribute-{{ $definition->id }}">
                                @if (in_array($definition->code, ['marque', 'modele']))
                                    <span x-text="['vehicle','hire'].includes(profile) ? @js(ListingDetails::labels('vehicle')[$definition->code]) : @js($definition->label)">{{ $definition->label }}</span>
                                @else
                                    {{ $definition->label }}
                                @endif
                                @if ($definition->type === 'choice')
                                    <select class="market-input" id="attribute-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" @required($definition->required)>
                                        <option value="">Choisir</option>
                                        @foreach ($definition->options ?? [] as $option)<option @selected($value === $option)>{{ $option }}</option>@endforeach
                                    </select>
                                @else
                                    <input class="market-input" id="attribute-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" type="{{ $definition->type === 'integer' ? 'number' : 'text' }}" value="{{ is_scalar($value) ? $value : '' }}" @required($definition->required)
                                        @if ($definition->id === $productId) x-model="productType" @endif
                                        @if ($definition->code === 'type_produit' && isset(ListingDetails::PRODUCTS[$child->slug])) list="types-{{ $child->id }}" @endif>
                                    @if ($definition->code === 'type_produit' && isset(ListingDetails::PRODUCTS[$child->slug]))
                                        <datalist id="types-{{ $child->id }}">
                                            @foreach (ListingDetails::PRODUCTS[$child->slug] as $product)
                                                <option value="{{ $product }}"></option>
                                            @endforeach
                                        </datalist>
                                    @endif
                                @endif
                            </label>
                        @endforeach
                    </fieldset>
                @endif
            @endforeach

            <x-panel title="Localisation et prix">
                <div class="grid gap-4">
                    <div class="grid gap-1.5">
                        <label for="location_id" class="text-sm font-semibold text-market-ink">Ville / commune et quartier</label>
                        <select id="location_id" name="location_id" x-model="locality" required class="market-input">
                            <option value="">Choisir une localisation</option>
                            @foreach ($communes as $commune)
                                <option value="{{ $commune->id }}" @selected($selectedLocation == $commune->id)>{{ $commune->name }}</option>
                                @foreach ($commune->children as $district)
                                    <option value="{{ $district->id }}" @selected($selectedLocation == $district->id)>{{ $commune->name }} · {{ $district->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-1.5">
                        <fieldset x-show="type !== 'free'" x-bind:disabled="type === 'free'" class="mt-3 grid gap-3 rounded-xl border border-market-line bg-market-paper/50 p-4">
                            <label class="grid gap-1.5 text-sm font-semibold" for="price">
                                <span x-text="(prices[profile] || 'Prix facultatif') + ' (FCFA)'">{{ $prices[$selectedProfile] ?? 'Prix facultatif' }} (FCFA)</span>
                                @php($enteredPrice = old('price', $listing->price))
                                <input id="price" name="price" type="number" min="1" max="999999999999" value="{{ is_scalar($enteredPrice) ? $enteredPrice : '' }}" class="market-input">
                            </label>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $listing->negotiable))> Prix négociable</label>
                        </fieldset>
                    </div>
                </div>
            </x-panel>

            @if ($profiles)
                @include('owner.listings.detail-fields')
            @endif

            <x-panel title="Photos">
                <div class="grid gap-4">
                    <div class="grid gap-1.5">
                        <label for="photos" class="text-sm font-semibold text-market-ink">Ajouter des photos</label>
                        <input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help" class="market-input py-2 text-sm">
                        <p id="photo-help" class="text-sm text-market-muted">Jusqu’à {{ config('marketplace.max_listing_images') }} photos par annonce, 4 Mo et 4 000 × 4 000 pixels par photo.</p>
                    </div>
                    @if ($listing->exists && $listing->images->isNotEmpty())
                        <fieldset class="grid grid-cols-2 gap-3 border-t border-market-line pt-4 sm:grid-cols-3">
                            <legend class="mb-2 text-sm font-semibold">Photos actuelles</legend>
                            @foreach ($listing->images as $image)
                                <label class="grid gap-2 text-sm">
                                    <img class="aspect-square w-full rounded-xl object-cover" src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'thumb']) }}" alt="Photo {{ $loop->iteration }}">
                                    <span class="flex items-center gap-2"><input type="checkbox" name="remove_images[]" value="{{ $image->reference }}" @checked(in_array($image->reference, (array) old('remove_images', []), true))> Retirer</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                </div>
            </x-panel>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" name="intent" value="save" class="inline-flex min-h-11 items-center justify-center rounded-full border border-market-line bg-white px-5 py-2.5 text-sm font-bold text-market-ink transition hover:border-market-green/50 hover:bg-market-paper">{{ $listing->status === 'published' ? 'Enregistrer les modifications' : 'Enregistrer' }}</button>
                @if (! $collecting && ($listing->status !== 'published' || ! $listing->expires_at?->isFuture()))
                    <x-button type="submit" name="intent" value="publish"><x-icon name="check" class="size-4" /> Publier</x-button>
                @endif
            </div>
        </form>

        @if ($listing->exists)
            <div class="mt-5 flex flex-wrap items-center gap-4 border-t border-market-line pt-4">
                <a class="market-link text-sm" href="{{ route('owner.contact.show', $listing->reference) }}"><x-icon name="whatsapp" class="size-4" /> Gérer le contact WhatsApp</a>
                @if ($listing->status !== 'archived')
                    <form method="post" action="{{ route('owner.listings.archive', $listing->reference) }}">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-red-800 underline">Archiver l’annonce</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</x-layout>
