<x-layout title="Importer des annonces">
    <a class="underline" href="{{ route('collection.index') }}">Collecte</a>
    <h1 class="mt-4 text-3xl font-semibold">Importer des annonces</h1>
    <p class="mt-3">CSV UTF-8 ou premier onglet XLSX. Jusqu’à 100 lignes et 1 Mo par fichier.</p>
    <p class="mt-2 break-words">Champs obligatoires · {{ implode(', ', \App\Services\CollectionImport::REQUIRED) }}</p>
    <p class="mt-2">Champs facultatifs · price, negotiable (0 ou 1), attribute_ID pour chaque attribut de la sous-catégorie.</p>
    @if ($errors->any())
        <ul role="alert" class="my-4 list-inside list-disc text-red-800">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <form class="mt-4 grid max-w-xl gap-3" method="post" enctype="multipart/form-data" action="{{ route('collection.import.preview') }}">
        @csrf
        <label class="grid gap-1">Fichier <input type="file" name="file" accept=".csv,.xlsx" required></label>
        <label class="grid gap-1">Séparateur CSV
            <select name="separator" class="rounded-lg border border-stone-400 p-2">
                <option value="semicolon">Point-virgule</option>
                <option value="comma">Virgule</option>
            </select>
        </label>
        <x-button type="submit">Prévisualiser</x-button>
    </form>
    @isset($preview)
        <h2 class="mt-6 text-xl font-semibold">Prévisualisation</h2>
        @if ($preview['errors'])
            <ul class="my-3 list-inside list-disc text-red-800">
                @foreach ($preview['errors'] as $line => $messages)
                    <li>Ligne {{ $line }} · {{ implode(' ', $messages) }}</li>
                @endforeach
            </ul>
        @endif
        @if ($preview['valid'])
            <ul class="my-3 divide-y divide-stone-200">
                @foreach ($preview['valid'] as $line => $row)
                    <li class="py-2">Ligne {{ $line }} · {{ $row['title'] }} · {{ \App\Models\CollectionRecord::SOURCES[$row['source']] }}</li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('collection.import.store') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-button type="submit">Importer les {{ count($preview['valid']) }} lignes valides</x-button>
            </form>
        @endif
    @endisset
</x-layout>
