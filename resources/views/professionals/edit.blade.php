<x-layout title="Ma vitrine professionnelle">
    <header class="workspace-hero mb-5 flex flex-wrap items-center justify-between gap-4 sm:p-7">
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-market-gold hover:underline"><x-icon name="arrow-left" class="size-4" /> Mon compte</a>
            <h1 class="mt-2">Ma vitrine professionnelle</h1>
            <p class="mt-1 text-sm text-white/80">Présentez votre activité et indiquez où vos clients peuvent vous trouver.</p>
        </div>
        @if ($profile)
            <a class="market-action market-action-light gap-2" href="{{ route('professionals.show', $profile->reference) }}"><x-icon name="external" class="size-4" /> Voir ma vitrine</a>
        @endif
    </header>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start"
        x-data="{ business: '', bio: '', email: '', town: '' }">
        <x-panel title="Informations publiques" padding="p-5 sm:p-7">
            <form class="market-fields gap-y-5" method="post" action="{{ route('professionals.save') }}">
                @csrf
                @method('PUT')
                <x-field name="name" x-model.fill="business" placeholder="Ex. Atelier du Littoral" label="Nom professionnel" :value="$profile?->name" required maxlength="120" />
                <label class="grid gap-1.5 text-sm font-semibold">Zone d’intervention
                    <select name="location_id" required x-init="town = $el.value ? $el.selectedOptions[0].text : ''" @change="town = $el.value ? $el.selectedOptions[0].text : ''" class="market-input">
                        <option value="">Choisir une commune</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id', $profile?->location_id) == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </label>
                <x-field wide name="public_email" x-model.fill="email" label="E-mail public (facultatif)" placeholder="contact@exemple.ga" type="email" :value="$profile?->public_email" maxlength="254" />
                <label class="field-wide grid gap-1.5 text-sm font-semibold">Description publique
                    <textarea name="description" x-model.fill="bio" rows="6" placeholder="Décrivez vos services, votre spécialité et vos disponibilités." minlength="20" maxlength="3000" required class="market-input">{{ old('description', $profile?->description) }}</textarea>
                    <span class="flex justify-between text-xs font-normal text-market-muted"><span>20 caractères minimum</span><span x-text="bio.length + ' / 3 000'"></span></span>
                </label>
                @if ($profile?->verified_at)
                    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">Une modification des informations publiques remet la vitrine en attente de vérification.</p>
                @endif
                <x-button type="submit" class="justify-self-start">Enregistrer la vitrine publique</x-button>
            </form>
        </x-panel>

        <aside class="grid min-w-0 gap-4">
            <section class="market-card overflow-hidden">
                <h2 class="bg-gradient-to-r from-market-forest to-emerald-800 px-5 pt-4 pb-12 text-sm font-semibold text-white">Aperçu de la vitrine</h2>
                <div class="px-5 pb-5">
                    <div class="-mt-8 grid size-16 place-items-center overflow-hidden rounded-2xl border-4 border-white bg-market-sand text-2xl font-bold text-market-green shadow-sm">
                        @if ($profile?->logo_path)
                            <img class="size-14 object-contain" src="{{ route('professionals.logo', $profile->reference) }}" alt="Logo de {{ $profile->name }}">
                        @else
                            <span x-text="business.trim().charAt(0).toUpperCase() || '✦'"></span>
                        @endif
                    </div>
                    <h3 class="mt-3 break-words text-xl font-bold" x-text="business.trim() || 'Votre entreprise'"></h3>
                    <p class="mt-1 flex items-center gap-1 text-sm text-market-muted"><x-icon name="map-pin" class="size-4" /><span x-text="town || 'Zone d’intervention'"></span></p>
                    <p class="mt-4 line-clamp-5 break-words whitespace-pre-line text-sm leading-6" x-text="bio.trim() || 'Votre description apparaîtra ici.'"></p>
                    <p x-show="email" class="mt-3 break-all border-t border-market-line pt-3 text-sm font-semibold text-market-green" x-text="email"></p>
                </div>
            </section>
            <x-panel title="Logo professionnel" :padding="'p-5'">
                @if ($profile)
                    <form class="grid min-w-0 gap-3" method="post" enctype="multipart/form-data" action="{{ route('professionals.logo.save') }}">
                        @csrf
                        <label class="grid min-w-0 gap-1.5 text-sm font-semibold">Choisir un fichier
                            <input class="market-input" type="file" name="logo" accept="image/jpeg,image/png,image/webp" required>
                        </label>
                        <x-button type="submit">Enregistrer le logo</x-button>
                    </form>
                @else
                    <p class="text-sm text-market-muted">Enregistrez d’abord la vitrine pour ajouter un logo.</p>
                @endif
            </x-panel>

            @if ($profile?->verified_at)
                <p class="flex items-start gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-950"><x-icon name="badge-check" class="mt-0.5 size-4 shrink-0" /> Votre vitrine est vérifiée.</p>
            @endif
        </aside>
    </div>
</x-layout>
