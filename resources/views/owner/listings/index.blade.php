<x-layout title="Mes annonces">
    <x-page-header eyebrow="Espace personnel" title="Mes annonces" description="Suivez la performance de vos publications et mettez-les à jour.">
        <a class="market-action" href="{{ route('owner.listings.create') }}"><x-icon name="plus" class="size-4" /> Déposer une annonce</a>
    </x-page-header>

    @include('moderation.errors')
    <div class="grid gap-3">
        @forelse ($listings as $listing)
            @php
                $state = ($listing->withdrawn || $listing->moderated_at)
                    ? 'Retirée après contrôle'
                    : ($listing->status === 'published' && ! $listing->expires_at?->isFuture()
                        ? 'Expirée'
                        : \App\Models\Listing::STATUSES[$listing->status]);
                $isLive = $listing->status === 'published' && $listing->expires_at?->isFuture() && ! $listing->withdrawn && ! $listing->moderated_at;
            @endphp
            <article class="market-card flex flex-wrap items-start gap-4 p-4 sm:p-5">
                <a href="{{ route('catalog.show', $listing->reference) }}" class="block w-24 shrink-0 overflow-hidden rounded-xl bg-market-sand sm:w-32">
                    @if ($listing->cover)
                        <img class="aspect-[4/3] w-full object-cover" src="{{ route('catalog.photo', [$listing->reference, $listing->cover->reference, 'thumb']) }}" alt="Photo de {{ $listing->title }}" loading="lazy">
                    @else
                        <span class="flex aspect-[4/3] w-full items-center justify-center text-market-muted"><x-icon name="photo" class="size-6" /></span>
                    @endif
                </a>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold',
                            'bg-emerald-50 text-emerald-900' => $isLive,
                            'bg-amber-50 text-amber-900' => ! $isLive && $state !== 'Expirée',
                            'bg-stone-100 text-stone-600' => $state === 'Expirée',
                        ])>
                            <span aria-hidden="true" class="size-1.5 rounded-full {{ $isLive ? 'bg-emerald-600' : ($state === 'Expirée' ? 'bg-stone-400' : 'bg-amber-500') }}"></span>
                            {{ $state }}
                        </span>
                        <span class="text-xs text-market-muted">{{ \App\Models\Listing::TYPES[$listing->transaction_type] }}</span>
                    </div>
                    <h2 class="mt-2 truncate font-bold"><a href="{{ route('catalog.show', $listing->reference) }}" class="hover:underline decoration-market-green/40 underline-offset-2">{{ $listing->title }}</a></h2>
                    <dl class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-stone-700">
                        <div><dt class="inline text-market-muted">Prix</dt> <dd class="inline font-semibold">{{ $listing->priceLabel() }}</dd></div>
                        <div><dt class="inline text-market-muted">Favoris</dt> <dd class="inline font-semibold">{{ $listing->favorites_count }}</dd></div>
                        <div><dt class="inline text-market-muted">Clics WhatsApp</dt> <dd class="inline font-semibold">{{ $listing->contacts_count }}</dd></div>
                        <div><dt class="inline text-market-muted">Conversations</dt> <dd class="inline font-semibold">{{ $listing->conversations_count }}</dd></div>
                    </dl>
                </div>

                <div class="flex w-full flex-wrap justify-end gap-2 sm:w-auto">
                    @unless ($listing->withdrawn)
                        <a class="market-chip" href="{{ route('owner.listings.edit', $listing->reference) }}"><x-icon name="sliders" class="size-4" /> Modifier</a>
                    @endunless
                    @if ($promotableIds->contains($listing->id))
                        <a class="market-action market-action-light gap-2" href="{{ route('payments.index', ['listing' => $listing->reference]) }}" aria-label="Booster {{ $listing->title }}">
                            <x-icon name="megaphone" class="size-4" /> Booster
                        </a>
                    @else
                        <button disabled class="market-chip cursor-not-allowed opacity-60" title="Seules les annonces en ligne peuvent être boostées.">
                            <x-icon name="megaphone" class="size-4" /> Booster
                        </button>
                    @endif
                </div>
            </article>
        @empty
            <x-empty-state title="Vous n’avez pas encore d’annonce" description="Créez une annonce pour l’enregistrer en brouillon ou la publier dans le catalogue." :href="route('owner.listings.create')" action="Créer une annonce" icon="list" />
        @endforelse
    </div>

    <div class="mt-6">{{ $listings->links() }}</div>
</x-layout>
