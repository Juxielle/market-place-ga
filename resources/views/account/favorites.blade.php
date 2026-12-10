<x-layout title="Mes favoris">
    <x-page-header eyebrow="Espace personnel" title="Mes favoris" description="Retrouvez les annonces que vous avez enregistrées pour les comparer plus tard.">
        <span class="market-chip"><x-icon name="heart" class="size-4" /> {{ $listings->total() }} {{ $listings->total() === 1 ? 'annonce enregistrée' : 'annonces enregistrées' }}</span>
    </x-page-header>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($listings as $listing)
            <div class="flex flex-col">
                <x-listing-card :listing="$listing" />
                <form method="post" action="{{ route('favorites.destroy', $listing->reference) }}" class="mt-2">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm font-semibold text-market-muted underline decoration-market-muted/40 underline-offset-4 transition hover:text-red-800 hover:decoration-red-800">Retirer des favoris</button>
                </form>
            </div>
        @empty
            <x-empty-state class="sm:col-span-2 xl:col-span-3" title="Aucun favori disponible" description="Enregistrez une annonce depuis sa fiche pour la retrouver ici." :href="route('catalog.index')" action="Voir les annonces" icon="heart" />
        @endforelse
    </div>

    <div class="mt-8">{{ $listings->links() }}</div>
</x-layout>
