<x-layout title="Administration">
    <header class="workspace-hero mb-7 flex flex-wrap items-center justify-between gap-5">
        <div>
            <h1>Administration</h1>
            <p class="mt-2 text-white/80">Connecté en tant que {{ auth()->user()->name }}.</p>
        </div>
        <a class="market-action market-action-light" href="{{ route('dashboard') }}">Retour à mon compte</a>
    </header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @can('review-collection')
            <x-destination-card :href="route('administration.overview')" title="Tableau de bord et gestion" description="Consulter les comptes, les annonces et le journal d’audit." />
            <x-destination-card :href="route('references.index', 'categories')" title="Référentiels" description="Gérer les catégories, les attributs, les communes et les quartiers." />
            <x-destination-card :href="route('monetization.index')" title="Monétisation" description="Gérer les offres, les campagnes publicitaires et les paiements." />
        @endcan
        @can('access-collection')
            <x-destination-card :href="route('collection.index')" title="Collecte d’annonces" description="Consulter les annonces collectées et leurs échéances." />
        @endcan
        @can('moderate-reports')
            <x-destination-card :href="route('moderation.reports')" title="Signalements de messages" description="Examiner les messages signalés par les membres." />
            <x-destination-card :href="route('content-moderation.index')" title="Signalements d’annonces et de comptes" description="Traiter les signalements et examiner les recours." />
            <x-destination-card :href="route('professionals.review')" title="Vérification des professionnels" description="Examiner les vitrines et gérer leur badge de vérification." />
        @endcan
    </div>
</x-layout>
