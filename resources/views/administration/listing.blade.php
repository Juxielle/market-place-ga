<x-layout title="Contrôle d’une annonce">
    <x-breadcrumb :items="[
        ['label' => 'Administration', 'url' => route('backoffice')],
        ['label' => 'Annonces', 'url' => route('administration.overview', ['section' => 'listings'])],
        ['label' => $listing->title],
    ]" />

    <x-page-header eyebrow="Contrôle de contenu" :title="$listing->title" :description="$listing->category->name.' · '.$listing->location->name.' · '.$listing->priceLabel()">
        <a class="market-chip" href="{{ route('content-moderation.index') }}"><x-icon name="shield-check" class="size-4" /> Voir les signalements</a>
        <a class="market-chip" href="{{ route('catalog.show', $listing->reference) }}"><x-icon name="external" class="size-4" /> Voir la fiche publique</a>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <div class="grid gap-6">
            <x-panel title="Description">
                <p class="whitespace-pre-wrap break-words text-sm leading-7 text-stone-700">{{ $listing->description }}</p>
            </x-panel>

            @php($visible = $listing->visibleValues())
            <x-panel title="Caractéristiques">
                <dl class="grid gap-3 sm:grid-cols-2">
                    @forelse ($listing->values->whereIn('definition.code', $visible->keys()) as $value)
                        <div class="rounded-xl border border-market-line bg-market-paper/40 px-4 py-3">
                            <dt class="text-xs font-bold tracking-wide text-market-muted uppercase">{{ $value->definition->label }}</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $value->value }}</dd>
                        </div>
                    @empty
                        <p class="text-sm text-market-muted">Aucune caractéristique renseignée.</p>
                    @endforelse
                </dl>
            </x-panel>

            <x-panel title="Photos">
                @if ($listing->images->isNotEmpty())
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($listing->images as $image)
                            <img class="aspect-[4/3] w-full rounded-xl object-cover" src="{{ route('administration.image', [$listing->reference, $image->reference]) }}" alt="Photo {{ $loop->iteration }}" loading="lazy">
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-market-muted">Aucune photo.</p>
                @endif
            </x-panel>
        </div>

        <aside class="grid gap-4 lg:sticky lg:top-24">
            <x-panel title="Informations clés">
                <dl class="grid gap-3 text-sm">
                    <div class="flex items-center justify-between gap-3 border-b border-market-line pb-2">
                        <dt class="text-market-muted">Prix</dt>
                        <dd class="font-semibold">{{ $listing->priceLabel() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-market-line pb-2">
                        <dt class="text-market-muted">Transaction</dt>
                        <dd class="font-semibold">{{ \App\Models\Listing::TYPES[$listing->transaction_type] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-market-line pb-2">
                        <dt class="text-market-muted">État</dt>
                        <dd class="font-semibold">{{ \App\Models\Listing::STATUSES[$listing->status] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-market-muted">Référence</dt>
                        <dd class="break-all text-right font-mono text-xs">{{ $listing->reference }}</dd>
                    </div>
                </dl>
            </x-panel>
        </aside>
    </div>
</x-layout>
