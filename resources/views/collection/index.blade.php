<x-layout title="Collecte">
    <h1 class="text-3xl font-semibold">Collecte</h1>
    @can('submit-collection')
        <a class="mt-4 inline-block underline" href="{{ route('collection.create') }}">Saisir une annonce collectée</a>
        <a class="ml-4 mt-4 inline-block underline" href="{{ route('collection.import.create') }}">Importer un fichier CSV ou XLSX</a>
    @endcan
    <dl class="my-5 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach (['Collectées' => $total, 'Autorisées' => $rate === null ? '—' : $rate.' %', 'Publiées' => $published, 'Expirées' => $expired, 'À vérifier' => $due] as $label => $value)
            <div class="rounded-lg bg-stone-100 p-3"><dt class="text-sm">{{ $label }}</dt><dd class="text-xl font-semibold">{{ $value }}</dd></div>
        @endforeach
    </dl>
    @if ($duplicateBatches->isNotEmpty())
        <details class="mb-5 rounded-xl border border-stone-200 bg-white p-4">
            <summary class="cursor-pointer font-semibold">Historique récent des doublons à l’import</summary>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($duplicateBatches as $batch)
                    <li>{{ \Illuminate\Support\Carbon::parse($batch->created_at)->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}
                        · {{ $batch->collector }} · Lignes {{ implode(', ', json_decode($batch->lines, true, flags: JSON_THROW_ON_ERROR)) }}</li>
                @endforeach
            </ul>
        </details>
    @endif
    @if ($breakdown->isNotEmpty())
        <details class="mb-5 rounded-lg border border-stone-200 p-3">
            <summary class="cursor-pointer font-semibold">Collectes par jour, source, catégorie et collecteur</summary>
            <div class="overflow-x-auto">
                <table class="mt-3 w-full text-left text-sm">
                    <thead><tr><th>Jour</th><th>Source</th><th>Catégorie</th><th>Collecteur</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach ($breakdown as $group)
                            <tr class="border-t border-stone-200"><td>{{ $group->collected_on }}</td><td>{{ \App\Models\CollectionRecord::SOURCES[$group->source] }}</td><td>{{ $group->category }}</td><td>{{ $group->collector }}</td><td>{{ $group->total }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
    <ul class="my-5 divide-y divide-stone-200">
        @forelse ($records as $record)
            <li class="py-3">
                @if ($reviews)
                    <a class="font-semibold underline" href="{{ route('collection.show', $record) }}">{{ $record->listing->title }}</a>
                @else
                    <span class="font-semibold">{{ $record->listing->title }}</span>
                @endif
                <p class="text-sm">{{ \App\Models\CollectionRecord::SOURCES[$record->source] }} · {{ match ($record->status) {
                    'pending' => 'Autorisation à vérifier',
                    'published' => match (true) {
                        ! $record->listing->expires_at?->isFuture() => 'Expirée',
                        $record->needsAvailabilityCheck() => 'Disponibilité à vérifier',
                        default => 'Publiée',
                    },
                    'withdrawn' => 'Retirée',
                    'sold' => 'Vendue',
                    'rented' => 'Louée',
                } }}</p>
                @if ($record->availability_reminded_at && $record->listing->owner_id === null && $record->needsAvailabilityCheck())
                    <p class="mt-1 text-sm font-semibold text-market-green">Rappel de disponibilité envoyé au collecteur.</p>
                @endif
            </li>
        @empty
            <li class="py-3">Aucune annonce collectée.</li>
        @endforelse
    </ul>
    {{ $records->links() }}
</x-layout>
