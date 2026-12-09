<x-layout title="Mes favoris">
    <h1 class="text-3xl font-semibold tracking-tight">Mes favoris</h1>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @forelse ($listings as $listing)
            <div>
                <x-listing-card :listing="$listing" />
                <form method="post" action="{{ route('favorites.destroy', $listing->reference) }}" class="mt-2">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm font-semibold underline">Retirer des favoris</button>
                </form>
            </div>
        @empty
            <x-empty-state class="col-span-full" title="Aucun favori disponible" description="Enregistrez une annonce depuis sa fiche pour la retrouver ici." :href="route('catalog.index')" action="Voir les annonces" />
        @endforelse
    </div>
    <div class="mt-8">{{ $listings->links() }}</div>
</x-layout>
