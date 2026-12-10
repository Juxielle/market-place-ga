<x-layout title="Importer des annonces">
    <x-breadcrumb :items="[
        ['label' => 'Collecte', 'url' => route('collection.index')],
        ['label' => 'Importer des annonces'],
    ]" />

    <x-page-header eyebrow="Collecte" title="Importer des annonces" description="Chargez un fichier CSV ou XLSX pour prévisualiser les lignes avant leur création." />

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <x-panel title="Fichier à importer" description="CSV UTF-8 ou premier onglet XLSX. Jusqu’à 100 lignes et 1 Mo par fichier.">
            <form class="grid gap-4" method="post" enctype="multipart/form-data" action="{{ route('collection.import.preview') }}">
                @csrf
                <label class="grid gap-1.5 text-sm font-semibold">Fichier
                    <input class="market-input py-2" type="file" name="file" accept=".csv,.xlsx" required>
                </label>
                <label class="grid gap-1.5 text-sm font-semibold">Séparateur CSV
                    <select name="separator" class="market-input">
                        <option value="semicolon">Point-virgule</option>
                        <option value="comma">Virgule</option>
                    </select>
                </label>
                <x-button type="submit" class="justify-self-start"><x-icon name="eye" class="size-4" /> Prévisualiser</x-button>
            </form>
        </x-panel>

        <x-panel title="Format attendu" description="Colonnes reconnues dans le fichier.">
            <div class="grid gap-4 text-sm">
                <div>
                    <p class="market-label">Champs obligatoires</p>
                    <p class="mt-1.5 break-words text-stone-700">{{ implode(', ', \App\Services\CollectionImport::REQUIRED) }}</p>
                </div>
                <div class="border-t border-market-line pt-4">
                    <p class="market-label">Champs facultatifs</p>
                    <p class="mt-1.5 text-stone-700">price, negotiable (0 ou 1), attribute_ID pour chaque attribut de la sous-catégorie.</p>
                </div>
            </div>
        </x-panel>
    </div>

    @isset($preview)
        <x-panel class="mt-6" title="Prévisualisation">
            @if ($preview['errors'])
                <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($preview['errors'] as $line => $messages)
                            <li>Ligne {{ $line }} · {{ implode(' ', $messages) }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($preview['valid'])
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[32rem] text-left text-sm">
                        <thead class="border-b border-market-line text-xs font-bold tracking-wide text-market-muted uppercase">
                            <tr><th class="py-2 pr-4">Ligne</th><th class="py-2 pr-4">Titre</th><th class="py-2">Source</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($preview['valid'] as $line => $row)
                                <tr class="border-b border-market-line/70 last:border-0">
                                    <td class="py-2.5 pr-4 text-market-muted">{{ $line }}</td>
                                    <td class="py-2.5 pr-4 font-semibold">{{ $row['title'] }}</td>
                                    <td class="py-2.5">{{ \App\Models\CollectionRecord::SOURCES[$row['source']] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <form method="post" action="{{ route('collection.import.store') }}" class="mt-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <x-button type="submit">Importer les {{ count($preview['valid']) }} lignes valides</x-button>
                </form>
            @endif
        </x-panel>
    @endisset
</x-layout>
