<x-layout title="Mes favoris">
    <x-page-header eyebrow="Espace personnel" title="Mes favoris" description="Retrouvez les annonces que vous avez enregistrées pour les comparer plus tard.">
        <span class="market-chip"><x-icon name="heart" class="size-4" /> {{ $listings->total() }} {{ $listings->total() === 1 ? 'annonce enregistrée' : 'annonces enregistrées' }}</span>
    </x-page-header>

    {{-- Le menu et son espacement occupent 15,25 rem, contre 18 rem pour les filtres du catalogue. --}}
    <x-listing-grid class="lg:mr-11">
        @forelse ($listings as $listing)
            <x-listing-card :listing="$listing" :favorite="true" />
        @empty
            <x-empty-state class="col-span-full" title="Aucun favori disponible" description="Enregistrez une annonce depuis sa fiche pour la retrouver ici." :href="route('catalog.index')" action="Voir les annonces" icon="heart" />
        @endforelse
    </x-listing-grid>

    <div class="mt-8">{{ $listings->links() }}</div>
</x-layout>
