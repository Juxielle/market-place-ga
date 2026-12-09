<x-layout title="Mon compte">
    <header class="workspace-hero mb-7 flex flex-wrap items-center justify-between gap-5">
        <div class="min-w-0">
            <h1>Mon compte</h1>
            <p class="mt-2 break-words font-semibold">{{ auth()->user()->name }}</p>
            <p class="break-all text-sm text-white/80">{{ auth()->user()->email }}</p>
        </div>
        <a class="market-action market-action-light" href="{{ route('owner.listings.create') }}">Déposer une annonce</a>
    </header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-destination-card :href="route('owner.listings.index')" title="Mes annonces" description="Modifier vos publications et consulter leurs statistiques." />
        <x-destination-card :href="route('favorites.index')" title="Mes favoris" description="Retrouver les annonces que vous avez enregistrées." />
        <x-destination-card :href="route('messages.index')" title="Messagerie" description="Retrouver vos échanges avec les acheteurs et les vendeurs." />
        <x-destination-card :href="route('professionals.edit')" title="Ma vitrine professionnelle" description="Présenter votre activité, vos coordonnées et vos annonces." />
        <x-destination-card :href="route('payments.index')" title="Promotions et abonnements" description="Consulter les offres disponibles et l’historique de vos paiements." />
        <x-destination-card :href="route('appeals.index')" title="Décisions et recours" description="Consulter les décisions qui vous concernent et suivre vos recours." />
        @can('access-backoffice')
            <x-destination-card :href="route('backoffice')" title="Accéder à l’administration" description="Ouvrir les outils accessibles à votre rôle." />
        @endcan
    </div>

    @if (config('session.driver') === 'database')
        <livewire:account-sessions />
    @endif
</x-layout>
