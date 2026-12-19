<x-layout title="Ma vitrine professionnelle">
    <x-page-header eyebrow="Espace personnel" title="Ma vitrine professionnelle" description="Présentez votre activité, votre zone d’intervention et vos coordonnées publiques.">
        @if ($profile)
            <a class="market-chip" href="{{ route('professionals.show', $profile->reference) }}"><x-icon name="external" class="size-4" /> Voir ma vitrine</a>
        @endif
    </x-page-header>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <x-panel title="Informations publiques">
            <form class="market-fields" method="post" action="{{ route('professionals.save') }}">
                @csrf
                @method('PUT')
                <x-field name="name" label="Nom professionnel public" :value="$profile?->name" required maxlength="120" />
                <label class="grid gap-1.5 text-sm font-semibold">Zone d’intervention
                    <select name="location_id" required class="market-input">
                        <option value="">Choisir une commune</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id', $profile?->location_id) == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </label>
                <x-field wide name="public_email" label="E-mail à afficher publiquement (facultatif)" type="email" :value="$profile?->public_email" maxlength="254" />
                <label class="field-wide grid gap-1.5 text-sm font-semibold">Description publique
                    <textarea name="description" rows="3" minlength="20" maxlength="3000" required class="market-input">{{ old('description', $profile?->description) }}</textarea>
                </label>
                @if ($profile?->verified_at)
                    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">Une modification des informations publiques remet la vitrine en attente de vérification.</p>
                @endif
                <x-button type="submit" class="justify-self-start">Enregistrer la vitrine publique</x-button>
            </form>
        </x-panel>

        <aside class="grid gap-4">
            <x-panel title="Logo professionnel" :padding="'p-5'">
                @if ($profile?->logo_path)
                    <img class="mx-auto mb-4 size-24 rounded-2xl border border-market-line object-contain p-2" src="{{ route('professionals.logo', $profile->reference) }}" alt="Logo de {{ $profile->name }}">
                @endif
                @if ($profile)
                    <form class="grid gap-3" method="post" enctype="multipart/form-data" action="{{ route('professionals.logo.save') }}">
                        @csrf
                        <label class="grid gap-1.5 text-sm font-semibold">Choisir un fichier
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
