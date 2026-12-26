@php
    use App\Models\ListingDetails;

    $creating = ! $listing->exists && ! $collecting;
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
    $productType = old('attributes.'.$productId, $currentValues->get($productId, ''));
    $selectedProfile = $profiles[(int) $selectedCategory][is_string($selectedType) ? $selectedType : ''] ?? null;
    $houseDefaults = $listing->exists ? [] : [
        'commission' => 30,
        'visit_fee' => 5000,
        'terms' => "Loyer + Caution + Frais d'agence + Frais de visite",
    ];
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
            @if ($creating) data-listing-wizard data-errors="{{ json_encode($errors->keys()) }}" @endif
            class="grid gap-3"
            x-data="{ category: @js(is_scalar($selectedCategory) ? (string) $selectedCategory : ''), type: @js(is_scalar($selectedType) ? $selectedType : ''),
                locality: @js(is_scalar($selectedLocation) ? (string) $selectedLocation : ''),
                get needsDistrict() { return @js($communeIds).includes(this.locality) },
                profiles: @js($profiles),
                codes: @js(collect(array_keys($prices))->mapWithKeys(fn ($key) => [$key => ListingDetails::codes($key)])),
                allowed(code) {
                    return !this.profile || this.codes[this.profile].includes(code)
                        || (this.profile === 'product' && this.technical && @js(ListingDetails::TECH_FIELDS).includes(code))
                }, prices: @js($prices),
                productType: @js(is_string($productType) ? $productType : ''),
                get profile() { return this.profiles[this.category]?.[this.type] || '' },
                get technical() { return this.category === @js((string) $electronics?->id) && @js(ListingDetails::TECH).some(name => name.toLowerCase() === this.productType.trim().toLowerCase()) }
            }">
            @csrf
            @if ($listing->exists) @method('PATCH') @endif

            @if ($creating)
                @include('owner.listings.progress')
            @endif

            <div data-step="Annonce" class="grid min-w-0 gap-3">
                <x-panel padding="p-4" title="Informations générales">
                    <div class="market-fields">
                        @if ($collecting)
                            <div class="market-fields field-wide rounded-xl border border-market-line bg-market-paper/50 p-3">
                                <label class="grid gap-1.5 text-sm font-semibold">Source
                                    <select name="source" required class="market-input">
                                        @foreach (\App\Models\CollectionRecord::SOURCES as $key => $label)
                                            <option value="{{ $key }}" @selected(old('source') === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <x-field name="owner_name" label="Nom du propriétaire (privé)" required maxlength="150" />
                                <x-field wide name="owner_contact" label="Coordonnées du propriétaire (privées)" required maxlength="200" />
                            </div>
                        @endif

                        <x-field wide name="title" label="Titre ou libellé" :value="$listing->title" required minlength="5" maxlength="120" />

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
                        @unless ($creating)
                            <div x-show="profile !== 'house'" class="field-wide grid gap-1.5">
                                <label for="description" class="text-sm font-semibold text-market-ink">Description</label>
                                <textarea x-bind:disabled="profile === 'house'" id="description" name="description" rows="3" maxlength="10000" required class="market-input">{{ old('description', $listing->description) }}</textarea>
                            </div>
                        @endunless
                    </div>
                </x-panel>
                @unless ($creating)
                    @include('owner.listings.attributes')
                @endunless
            </div>

            <div data-step="Lieu et prix" class="grid min-w-0 gap-3">
                <x-panel padding="p-4" title="Localisation et prix">
                    <div class="market-fields">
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

                        <fieldset x-show="type !== 'free'" x-bind:disabled="type === 'free'" class="grid gap-2">
                            <label class="grid gap-1.5 text-sm font-semibold" for="price">
                                <span x-text="(prices[profile] || 'Prix facultatif') + ' (FCFA)'">{{ $prices[$selectedProfile] ?? 'Prix facultatif' }} (FCFA)</span>
                                @php($enteredPrice = old('price', $listing->price))
                                <input data-amount id="price" name="price" type="number" min="1" max="999999999999" value="{{ is_scalar($enteredPrice) ? $enteredPrice : '' }}" class="market-input">
                            </label>
                            <label x-show="!profile" class="flex items-center gap-2 text-sm"><input x-bind:disabled="!!profile" type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $listing->negotiable))> Prix négociable</label>
                        </fieldset>
                        @include('owner.listings.price-fields')
                    </div>
                </x-panel>
            </div>

            <div data-step="Détails" class="grid min-w-0 gap-3">
                @if ($creating)
                    <x-panel x-show="profile !== 'house'" padding="p-4" title="Description">
                        <div class="field-wide grid gap-1.5">
                            <label for="description" class="text-sm font-semibold text-market-ink">Décrivez votre offre en 20 caractères minimum</label>
                            <textarea x-bind:disabled="profile === 'house'" id="description" name="description" rows="5" minlength="20" maxlength="10000" required class="market-input">{{ old('description', $listing->description) }}</textarea>
                        </div>
                    </x-panel>
                    @include('owner.listings.attributes')
                @endif

                @if ($profiles)
                    @include('owner.listings.detail-fields')
                @endif
            </div>

            <div data-step="Photos et récapitulatif" class="grid min-w-0 gap-3">
                <x-panel padding="p-4" title="Photos">
                    <x-slot:actions>
                        <label for="photos" data-tip="Ajouter des photos" class="photo-control relative grid size-10 cursor-pointer place-items-center rounded-xl bg-market-green text-white hover:bg-market-forest">
                            <x-icon name="plus" class="size-5" />
                            <input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"
                                data-photo-limit="{{ config('marketplace.max_listing_images') }}" aria-label="Ajouter des photos"
                                class="sr-only">
                        </label>
                    </x-slot:actions>
                    <div class="grid gap-3">
                        <div class="grid gap-1.5">
                            <div id="photo-feedback" role="alert" class="space-y-1 text-sm" @if (! $errors->hasAny(['photos', 'photos.*'])) hidden @endif>
                                <p id="photo-error" class="text-red-800 empty:hidden"></p>
                                <p class="text-market-muted">Jusqu’à {{ config('marketplace.max_listing_images') }} photos par annonce, en une ou plusieurs fois. JPEG, PNG ou WebP, 4 Mo et 4 000 × 4 000 pixels maximum par photo.</p>
                                <p id="photo-status" class="font-semibold text-market-green"></p>
                            </div>
                            <ul id="photo-previews" aria-label="Nouvelles photos" class="photo-strip mt-2 empty:hidden"></ul>
                            <template id="photo-preview">
                                <li class="relative min-w-0">
                                    <img class="aspect-square w-full rounded-lg object-cover" alt="">
                                    <button type="button" class="photo-control photo-remove" data-tip="Retirer">
                                        <x-icon name="trash" class="size-4" />
                                    </button>
                                </li>
                            </template>
                        </div>
                        @if ($listing->exists && $listing->images->isNotEmpty())
                            <fieldset class="photo-strip min-w-0 border-t border-market-line pt-4">
                                <legend class="mb-2 text-sm font-semibold">Photos actuelles</legend>
                                @foreach ($listing->images as $image)
                                    <div class="relative min-w-0">
                                        <img class="aspect-square w-full rounded-lg object-cover" src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'thumb']) }}" alt="Photo {{ $loop->iteration }}">
                                        <label class="photo-control photo-remove" data-tip="Retirer">
                                            <input class="peer sr-only" type="checkbox" name="remove_images[]" aria-label="Retirer la photo {{ $loop->iteration }}" value="{{ $image->reference }}" @checked(in_array($image->reference, (array) old('remove_images', []), true))>
                                            <x-icon name="trash" class="size-4 peer-checked:hidden" />
                                            <x-icon name="plus" class="hidden size-4 peer-checked:block" />
                                        </label>
                                    </div>
                                @endforeach
                            </fieldset>
                        @endif
                    </div>
                </x-panel>

                @if ($creating)
                    <x-panel padding="p-4" title="Votre annonce en bref">
                        <dl class="grid gap-3 text-sm sm:grid-cols-2 md:grid-cols-3">
                            @foreach (['title' => 'Titre', 'category_id' => 'Catégorie', 'transaction_type' => 'Transaction', 'location_id' => 'Localisation', 'price' => 'Prix', 'photos' => 'Photos sélectionnées'] as $field => $label)
                                <div class="min-w-0">
                                    <dt class="text-market-muted">{{ $label }}</dt>
                                    <dd data-summary="{{ $field }}" class="break-words font-bold"></dd>
                                </div>
                            @endforeach
                        </dl>
                    </x-panel>
                @endif
            </div>

            @if ($creating)
                <div data-navigation hidden class="flex items-center justify-between gap-2">
                    <button type="button" data-back class="market-chip min-h-11">Précédent</button>
                    <x-button type="button" data-next>Suivant <x-icon name="arrow-right" class="size-4" /></x-button>
                </div>
            @endif
            <div data-actions class="flex flex-wrap items-center gap-3">
                <button type="submit" name="intent" value="save" class="inline-flex min-h-11 items-center justify-center rounded-full border border-market-line bg-white px-5 py-2.5 text-sm font-bold text-market-ink transition hover:border-market-green/50 hover:bg-market-paper">{{ $listing->status === 'published' ? 'Enregistrer les modifications' : ($creating ? 'Enregistrer le brouillon' : 'Enregistrer') }}</button>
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
