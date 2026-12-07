<x-layout title="Ma vitrine professionnelle">
    <h1 class="text-3xl font-semibold">Ma vitrine professionnelle</h1>
    @if ($errors->any())
        <ul role="alert" class="my-4 list-inside list-disc text-red-800">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <form class="mt-5 grid max-w-xl gap-4" method="post" action="{{ route('professionals.save') }}">
        @csrf
        @method('PUT')
        <x-field name="name" label="Nom professionnel public" :value="$profile?->name" required maxlength="120" />
        <label class="grid gap-1">Description publique
            <textarea name="description" rows="5" minlength="20" maxlength="3000" required class="rounded-lg border border-stone-400 p-2">{{ old('description', $profile?->description) }}</textarea>
        </label>
        <label class="grid gap-1">Zone d’intervention
            <select name="location_id" required class="rounded-lg border border-stone-400 p-2">
                <option value="">Choisir une commune</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected(old('location_id', $profile?->location_id) == $location->id)>{{ $location->name }}</option>
                @endforeach
            </select>
        </label>
        <x-field name="public_email" label="E-mail à afficher publiquement (facultatif)" type="email" :value="$profile?->public_email" maxlength="254" />
        @if ($profile?->verified_at)
            <p class="text-sm">Une modification des informations publiques remet la vitrine en attente de vérification.</p>
        @endif
        <x-button type="submit">Enregistrer la vitrine publique</x-button>
    </form>
    @if ($profile)
        <form class="mt-6 grid max-w-xl gap-3" method="post" enctype="multipart/form-data" action="{{ route('professionals.logo.save') }}">
            @csrf
            <label class="grid gap-1">Logo professionnel <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required></label>
            <x-button type="submit">Enregistrer le logo</x-button>
        </form>
    @endif
</x-layout>
