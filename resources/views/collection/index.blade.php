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
                } }}</p>
            </li>
        @empty
            <li class="py-3">Aucune annonce collectée.</li>
        @endforelse
    </ul>
    {{ $records->links() }}
</x-layout>
