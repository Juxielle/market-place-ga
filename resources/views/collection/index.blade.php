<x-layout title="Collecte">
    <x-page-header eyebrow="Administration" title="Collecte" description="Suivez les annonces recueillies sur le terrain et contrôlez leurs autorisations.">
        @can('submit-collection')
            <div class="flex flex-wrap gap-2">
                <a class="market-action" href="{{ route('collection.create') }}"><x-icon name="plus" class="size-4" /> Saisir une annonce collectée</a>
                <a class="market-chip" href="{{ route('collection.import.create') }}"><x-icon name="document" class="size-4" /> Importer un fichier CSV ou XLSX</a>
            </div>
        @endcan
    </x-page-header>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        @foreach (['Collectées' => [$total, 'archive'], 'Autorisées' => [$rate === null ? '—' : $rate.' %', 'shield-check'], 'Publiées' => [$published, 'check'], 'Expirées' => [$expired, 'clock'], 'À vérifier' => [$due, 'flag']] as $label => [$value, $icon])
            <x-stat-card :label="$label" :value="$value" :icon="$icon" :tone="$label === 'À vérifier' && $due > 0 ? 'gold' : 'default'" />
        @endforeach
    </div>

    @if ($duplicateBatches->isNotEmpty())
        <details class="market-card mt-6 p-4">
            <summary class="cursor-pointer text-sm font-bold">Historique récent des doublons à l’import</summary>
            <ul class="mt-3 space-y-2 text-sm text-stone-700">
                @foreach ($duplicateBatches as $batch)
                    <li>{{ \Illuminate\Support\Carbon::parse($batch->created_at)->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}
                        · {{ $batch->collector }} · Lignes {{ implode(', ', json_decode($batch->lines, true, flags: JSON_THROW_ON_ERROR)) }}</li>
                @endforeach
            </ul>
        </details>
    @endif

    @if ($breakdown->isNotEmpty())
        <details class="market-card mt-4 p-4">
            <summary class="cursor-pointer text-sm font-bold">Collectes par jour, source, catégorie et collecteur</summary>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead class="border-b border-market-line text-xs font-bold tracking-wide text-market-muted uppercase">
                        <tr><th class="py-2 pr-4">Jour</th><th class="py-2 pr-4">Source</th><th class="py-2 pr-4">Catégorie</th><th class="py-2 pr-4">Collecteur</th><th class="py-2">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($breakdown as $group)
                            <tr class="border-b border-market-line/70 last:border-0"><td class="py-2.5 pr-4">{{ $group->collected_on }}</td><td class="py-2.5 pr-4">{{ \App\Models\CollectionRecord::SOURCES[$group->source] }}</td><td class="py-2.5 pr-4">{{ $group->category }}</td><td class="py-2.5 pr-4">{{ $group->collector }}</td><td class="py-2.5 font-semibold">{{ $group->total }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif

    <x-panel class="mt-6" title="Annonces collectées" :padding="'p-0'">
        <ul class="divide-y divide-market-line">
            @forelse ($records as $record)
                <li class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                    <div class="min-w-0">
                        @if ($reviews)
                            <a class="font-semibold underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('collection.show', $record) }}">{{ $record->listing->title }}</a>
                        @else
                            <span class="font-semibold">{{ $record->listing->title }}</span>
                        @endif
                        <p class="mt-1 text-sm text-market-muted">{{ \App\Models\CollectionRecord::SOURCES[$record->source] }} · {{ match ($record->status) {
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
                    </div>
                    @if ($reviews)
                        <a class="market-chip shrink-0" href="{{ route('collection.show', $record) }}">Examiner</a>
                    @endif
                </li>
            @empty
                <li class="px-5 py-6"><x-empty-state title="Aucune annonce collectée" description="Les annonces recueillies apparaîtront ici avec leur statut d’autorisation." icon="archive" /></li>
            @endforelse
        </ul>
        @if ($records->hasPages())
            <div class="border-t border-market-line px-5 py-4">{{ $records->links() }}</div>
        @endif
    </x-panel>
</x-layout>
