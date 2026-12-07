@php
    $title = $collecting ? 'Saisir une annonce collectée' : ($listing->exists ? 'Modifier l’annonce' : 'Déposer une annonce');
    $currentValues = $listing->exists ? $listing->values->pluck('value', 'category_attribute_id') : collect();
    $selectedCategory = old('category_id', $listing->category_id);
@endphp
<x-layout :title="$title">
    <div class="mx-auto max-w-2xl">
        <a href="{{ $collecting ? route('collection.index') : route('owner.listings.index') }}" class="text-sm font-semibold underline">{{ $collecting ? 'Collecte' : 'Mes annonces' }}</a>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
        @if ($errors->any())
            <ul role="alert" class="mt-4 list-inside list-disc rounded-lg bg-red-50 p-4 text-sm text-red-900">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <form method="post" enctype="multipart/form-data"
            action="{{ $listing->exists ? route('owner.listings.update', $listing->reference) : route($collecting ? 'collection.store' : 'owner.listings.store') }}"
            class="mt-6 grid gap-5 rounded-2xl border border-stone-200 bg-white p-5 sm:p-8"
            x-data="{ category: @js(is_scalar($selectedCategory) ? (string) $selectedCategory : '') }">
            @csrf
            @if ($listing->exists) @method('PATCH') @endif
            @if ($collecting)
                <label class="grid gap-1">Source
                    <select name="source" required class="rounded-lg border border-stone-400 p-2">
                        @foreach (\App\Models\CollectionRecord::SOURCES as $key => $label)
                            <option value="{{ $key }}" @selected(old('source') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <x-field name="owner_name" label="Nom du propriétaire (privé)" required maxlength="150" />
                <x-field name="owner_contact" label="Coordonnées du propriétaire (privées)" required maxlength="200" />
            @endif
            <x-field name="title" label="Titre" :value="$listing->title" required maxlength="120" />
            <div class="grid gap-1.5">
                <label for="description" class="text-sm font-medium">Description</label>
                <textarea id="description" name="description" rows="6" maxlength="10000" required class="rounded-lg border border-stone-400 px-3 py-2.5">{{ old('description', $listing->description) }}</textarea>
            </div>
            <div class="grid gap-1.5">
                <label for="category_id" class="text-sm font-medium">Sous-catégorie</label>
                <select id="category_id" name="category_id" x-model="category" required class="rounded-lg border border-stone-400 px-3 py-2.5">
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
            @foreach ($categoryGroups->flatMap->children as $child)
                @if ($child->definitions->isNotEmpty())
                    <fieldset x-show="category === '{{ $child->id }}'" x-bind:disabled="category !== '{{ $child->id }}'" class="grid gap-3 rounded-lg bg-stone-50 p-4">
                        <legend class="text-sm font-semibold">Caractéristiques · {{ $child->name }}</legend>
                        @foreach ($child->definitions as $definition)
                            @php($value = old('attributes.'.$definition->id, $currentValues->get($definition->id)))
                            <label class="grid gap-1 text-sm" for="attribute-{{ $definition->id }}">{{ $definition->label }}
                                @if ($definition->type === 'choice')
                                    <select class="rounded-lg border border-stone-400 bg-white px-3 py-2" id="attribute-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" @required($definition->required)>
                                        <option value="">Choisir</option>
                                        @foreach ($definition->options ?? [] as $option)<option @selected($value === $option)>{{ $option }}</option>@endforeach
                                    </select>
                                @else
                                    <input class="rounded-lg border border-stone-400 bg-white px-3 py-2" id="attribute-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" type="{{ $definition->type === 'integer' ? 'number' : 'text' }}" value="{{ $value }}" @required($definition->required)>
                                @endif
                            </label>
                        @endforeach
                    </fieldset>
                @endif
            @endforeach
            <div class="grid gap-1.5">
                <label for="location_id" class="text-sm font-medium">Commune ou quartier</label>
                <select id="location_id" name="location_id" required class="rounded-lg border border-stone-400 px-3 py-2.5">
                    <option value="">Choisir une localisation</option>
                    @foreach ($communes as $commune)
                        <option value="{{ $commune->id }}" @selected(old('location_id', $listing->location_id) == $commune->id)>{{ $commune->name }}</option>
                        @foreach ($commune->children as $district)
                            <option value="{{ $district->id }}" @selected(old('location_id', $listing->location_id) == $district->id)>{{ $commune->name }} · {{ $district->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div class="grid gap-1.5" x-data="{ type: @js(old('transaction_type', $listing->transaction_type ?? 'sale')) }">
                <label for="transaction_type" class="text-sm font-medium">Type de transaction</label>
                <select id="transaction_type" name="transaction_type" x-model="type" required class="rounded-lg border border-stone-400 px-3 py-2.5">
                    @foreach (\App\Models\Listing::TYPES as $type => $label)
                        @if ($type !== 'free' || config('marketplace.free_offers'))
                            <option value="{{ $type }}" @selected(old('transaction_type', $listing->transaction_type) === $type)>{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
                <fieldset x-show="type !== 'free'" x-bind:disabled="type === 'free'" class="mt-3 grid gap-3">
                    <x-field name="price" label="Prix facultatif (FCFA)" type="number" :value="$listing->price" min="1" max="999999999999" />
                    <label class="flex gap-2 text-sm"><input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $listing->negotiable))> Prix négociable</label>
                </fieldset>
            </div>
            <div class="grid gap-1.5">
                <label for="photos" class="text-sm font-medium">Photos</label>
                <input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help" class="text-sm">
                <p id="photo-help" class="text-sm text-stone-600">Jusqu’à {{ config('marketplace.max_listing_images') }} photos par annonce, 4 Mo et 4 000 × 4 000 pixels par photo.</p>
            </div>
            @if ($listing->exists && $listing->images->isNotEmpty())
                <fieldset class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <legend class="mb-2 text-sm font-semibold">Photos actuelles</legend>
                    @foreach ($listing->images as $image)
                        <label class="grid gap-2 text-sm">
                            <img class="aspect-square w-full rounded-lg object-cover" src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'thumb']) }}" alt="Photo {{ $loop->iteration }}">
                            <span><input type="checkbox" name="remove_images[]" value="{{ $image->reference }}" @checked(in_array($image->reference, (array) old('remove_images', []), true))> Retirer</span>
                        </label>
                    @endforeach
                </fieldset>
            @endif
            <div class="flex flex-wrap gap-3">
                <button type="submit" name="intent" value="save" class="rounded-lg border border-stone-400 px-4 py-3 font-semibold">{{ $listing->status === 'published' ? 'Enregistrer les modifications' : 'Enregistrer' }}</button>
                @if (! $collecting && ($listing->status !== 'published' || ! $listing->expires_at?->isFuture()))
                    <x-button type="submit" name="intent" value="publish">Publier</x-button>
                @endif
            </div>
        </form>
        @if ($listing->exists)
            <a class="mt-4 inline-block text-sm font-semibold underline" href="{{ route('owner.contact.show', $listing->reference) }}">Gérer le contact WhatsApp</a>
        @endif
        @if ($listing->exists && $listing->status !== 'archived')
            <form method="post" action="{{ route('owner.listings.archive', $listing->reference) }}" class="mt-4">
                @csrf
                <button type="submit" class="text-sm font-semibold text-red-800 underline">Archiver l’annonce</button>
            </form>
        @endif
    </div>
</x-layout>
