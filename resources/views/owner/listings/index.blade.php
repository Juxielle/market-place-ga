<x-layout title="Mes annonces">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-semibold tracking-tight">Mes annonces</h1>
        <a class="rounded-lg bg-emerald-900 px-4 py-3 font-semibold text-white" href="{{ route('owner.listings.create') }}">Déposer une annonce</a>
    </div>
    <ul class="mt-6 grid gap-3">
        @forelse ($listings as $listing)
            <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-200 bg-white p-4">
                <div>
                    <h2 class="font-semibold">{{ $listing->title }}</h2>
                    <p class="mt-1 text-sm text-stone-600">{{ ($listing->withdrawn || $listing->moderated_at) ? 'Retirée après contrôle' : ($listing->status === 'published' && ! $listing->expires_at?->isFuture() ? 'Expirée' : \App\Models\Listing::STATUSES[$listing->status]) }}</p>
                    <dl class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-stone-700">
                        <div><dt class="inline">Favoris</dt> <dd class="inline font-semibold">{{ $listing->favorites_count }}</dd></div>
                        <div><dt class="inline">Clics WhatsApp</dt> <dd class="inline font-semibold">{{ $listing->contacts_count }}</dd></div>
                        <div><dt class="inline">Conversations</dt> <dd class="inline font-semibold">{{ $listing->conversations_count }}</dd></div>
                    </dl>
                </div>
                @unless ($listing->withdrawn)
                    <a class="text-sm font-semibold underline" href="{{ route('owner.listings.edit', $listing->reference) }}">Modifier</a>
                @endunless
            </li>
        @empty
            <li><x-empty-state title="Vous n’avez pas encore d’annonce" description="Créez une annonce pour l’enregistrer en brouillon ou la publier dans le catalogue." :href="route('owner.listings.create')" action="Créer une annonce" /></li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $listings->links() }}</div>
</x-layout>
