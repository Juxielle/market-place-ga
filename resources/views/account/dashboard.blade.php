<x-layout title="Mon compte">
    <header class="workspace-hero relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-64 rounded-full border-[3rem] border-white/5"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-6">
            <div class="flex min-w-0 items-center gap-4">
                <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-2xl bg-market-gold text-lg font-extrabold text-market-ink">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="text-xs font-bold tracking-[0.14em] text-market-gold uppercase">Espace personnel</p>
                    <h1 class="mt-1">Mon compte</h1>
                    <p class="mt-1 break-words text-sm font-semibold text-white/90">{{ auth()->user()->name }}</p>
                    <p class="break-all text-sm text-white/70">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="market-action market-action-light" href="{{ route('owner.listings.create') }}"><x-icon name="plus" class="size-4" /> Déposer une annonce</a>
                <a class="market-action border border-white/25 bg-white/10 text-white hover:bg-white/20" href="{{ route('catalog.index') }}"><x-icon name="search" class="size-4" /> Explorer</a>
            </div>
        </div>
    </header>

    <h2 class="mt-8 mb-4 text-lg font-bold tracking-tight">Que souhaitez-vous faire ?</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-destination-card :href="route('owner.listings.index')" title="Mes annonces" description="Modifier vos publications et consulter leurs statistiques." icon="list" />
        <x-destination-card :href="route('favorites.index')" title="Mes favoris" description="Retrouver les annonces que vous avez enregistrées." icon="heart" />
        <x-destination-card :href="route('messages.index')" title="Messagerie" description="Retrouver vos échanges avec les acheteurs et les vendeurs." icon="chat" />
        <x-destination-card :href="route('professionals.edit')" title="Ma vitrine professionnelle" description="Présenter votre activité, vos coordonnées et vos annonces." icon="briefcase" />
        <x-destination-card :href="route('payments.index')" title="Promotions et abonnements" description="Consulter les offres disponibles et l’historique de vos paiements." icon="cash" />
        <x-destination-card :href="route('appeals.index')" title="Décisions et recours" description="Consulter les décisions qui vous concernent et suivre vos recours." icon="shield-check" />
        @can('access-backoffice')
            <x-destination-card :href="route('backoffice')" title="Accéder à l’administration" description="Ouvrir les outils accessibles à votre rôle." icon="grid" />
        @endcan
    </div>

    @if (config('session.driver') === 'database')
        <livewire:account-sessions />
    @endif
</x-layout>
