<x-layout title="Administration">
    <header class="workspace-hero relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-64 rounded-full border-[3rem] border-white/5"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-4">
                <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-2xl bg-market-gold text-market-ink"><x-icon name="shield-check" class="size-7" /></span>
                <div class="min-w-0">
                    <p class="text-xs font-bold tracking-[0.14em] text-market-gold uppercase">Back-office</p>
                    <h1 class="mt-1">Administration</h1>
                    <p class="mt-1 text-white/80">Connecté en tant que {{ auth()->user()->name }}.</p>
                </div>
            </div>
            <a class="market-action market-action-light" href="{{ route('catalog.index') }}"><x-icon name="search" class="size-4" /> Explorer le catalogue</a>
        </div>
    </header>

    <h2 class="mt-4 mb-2 text-lg font-bold tracking-tight">Outils de gestion</h2>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @can('review-collection')
            <x-destination-card :href="route('administration.overview')" title="Tableau de bord et gestion" description="Consulter les comptes, les annonces et le journal d’audit." icon="chart" />
            <x-destination-card :href="route('references.index', 'categories')" title="Référentiels" description="Gérer les catégories, les attributs, les communes et les quartiers." icon="list" />
            <x-destination-card :href="route('monetization.index')" title="Monétisation" description="Gérer les offres, les campagnes publicitaires et les paiements." icon="cash" />
        @endcan
        @can('access-collection')
            <x-destination-card :href="route('collection.index')" title="Collecte d’annonces" description="Consulter les annonces collectées et leurs échéances." icon="archive" />
        @endcan
        @can('moderate-reports')
            <x-destination-card :href="route('moderation.reports')" title="Signalements de messages" description="Examiner les messages signalés par les membres." icon="flag" />
            <x-destination-card :href="route('content-moderation.index')" title="Signalements d’annonces et de comptes" description="Traiter les signalements et examiner les recours." icon="shield-check" />
            <x-destination-card :href="route('professionals.review')" title="Vérification des professionnels" description="Examiner les vitrines et gérer leur badge de vérification." icon="badge-check" />
        @endcan
    </div>
</x-layout>
