@php
    $admin = request()->is('administration', 'administration/*');
    $links = $admin ? [
        ['backoffice', 'Accueil administration', 'backoffice', null, null, 'home'],
        ['administration.overview', 'Gestion', 'administration.*', 'review-collection', null, 'chart'],
        ['references.index', 'Référentiels', 'references.*', 'review-collection', 'categories', 'list'],
        ['collection.index', 'Collecte', 'collection.*', 'access-collection', null, 'archive'],
        ['moderation.reports', 'Messages signalés', 'moderation.*', 'moderate-reports', null, 'flag'],
        ['content-moderation.index', 'Signalements et recours', 'content-moderation.*', 'moderate-reports', null, 'shield-check'],
        ['professionals.review', 'Vérifications', 'professionals.review', 'moderate-reports', null, 'badge-check'],
        ['monetization.index', 'Monétisation', 'monetization.*', 'review-collection', null, 'cash'],
    ] : [
        ['dashboard', 'Vue d’ensemble', 'dashboard', null, null, 'grid'],
        ['owner.listings.index', 'Mes annonces', ['owner.listings.*', 'owner.contact.*'], null, null, 'list'],
        ['favorites.index', 'Favoris', 'favorites.*', null, null, 'heart'],
        ['messages.index', 'Messages', 'messages.*', null, null, 'chat'],
        ['professionals.edit', 'Ma vitrine', 'professionals.edit', null, null, 'briefcase'],
        ['payments.index', 'Offres et paiements', 'payments.*', null, null, 'cash'],
        ['appeals.index', 'Décisions et recours', 'appeals.*', null, null, 'shield-check'],
    ];
    $visibleLinks = collect($links)->filter(fn ($link) => ! $link[3] || auth()->user()->can($link[3]));
    $current = $visibleLinks->first(fn ($link) => request()->routeIs(...(array) $link[2]));
@endphp

<aside class="min-w-0 max-w-full lg:sticky lg:top-24" aria-label="{{ $admin ? 'Navigation administration' : 'Navigation du compte' }}"
    x-data="{ open: false }">
    <div class="market-card overflow-hidden">
        <div class="flex items-center gap-3 border-b border-market-line bg-market-paper/70 px-4 py-4">
            <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-market-green text-market-gold">
                <x-icon :name="$admin ? 'shield-check' : 'user'" class="size-5" />
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold">{{ $admin ? 'Administration' : auth()->user()->name }}</p>
                <p class="truncate text-xs text-market-muted">{{ $admin ? 'Outils de gestion' : 'Espace personnel' }}</p>
            </div>
        </div>

        <button type="button" @click="open = ! open" x-bind:aria-expanded="open" class="flex w-full items-center justify-between gap-3 border-b border-market-line px-4 py-3 text-sm font-semibold lg:hidden">
            <span class="flex min-w-0 items-center gap-2">
                <x-icon name="menu" class="size-4 shrink-0 text-market-muted" />
                <span class="truncate">{{ $current[1] ?? 'Navigation' }}</span>
            </span>
            <x-icon name="chevron-down" class="size-4 shrink-0 text-market-muted transition" x-bind:class="open ? 'rotate-180' : ''" />
        </button>

        <nav x-show="open" x-cloak class="grid gap-1 border-b border-market-line p-2 lg:hidden">
            <x-workspace-links :links="$visibleLinks" />
        </nav>

        <nav class="hidden gap-1 p-2 lg:grid">
            <x-workspace-links :links="$visibleLinks" />
        </nav>

        <div class="border-t border-market-line p-2">
            @if ($admin)
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-market-paper hover:text-market-green">
                    <x-icon name="arrow-left" class="size-4 shrink-0 text-market-muted" />
                    Retour à mon compte
                </a>
            @else
                @can('access-backoffice')
                    <a href="{{ route('backoffice') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-market-paper hover:text-market-green">
                        <x-icon name="shield-check" class="size-4 shrink-0 text-market-muted" />
                        Administration
                    </a>
                @endcan
            @endif
            <a href="{{ route('catalog.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-market-paper hover:text-market-green">
                <x-icon name="search" class="size-4 shrink-0 text-market-muted" />
                Explorer le catalogue
            </a>
        </div>
    </div>
</aside>
