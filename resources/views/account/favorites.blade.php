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
            <p class="col-span-full rounded-xl border border-stone-200 bg-white p-5">Aucun favori disponible. <a href="{{ route('catalog.index') }}" class="underline">Voir les annonces</a></p>
        @endforelse
    </div>
    <div class="mt-8">{{ $listings->links() }}</div>
</x-layout>
