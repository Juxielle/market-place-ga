@php
    $admin = request()->is('administration', 'administration/*');
    $links = $admin ? [
        ['backoffice', 'Accueil administration', 'backoffice', null, null],
        ['administration.overview', 'Gestion', 'administration.*', 'review-collection', null],
        ['references.index', 'Référentiels', 'references.*', 'review-collection', 'categories'],
        ['collection.index', 'Collecte', 'collection.*', 'access-collection', null],
        ['moderation.reports', 'Messages signalés', 'moderation.*', 'moderate-reports', null],
        ['content-moderation.index', 'Signalements et recours', 'content-moderation.*', 'moderate-reports', null],
        ['professionals.review', 'Vérifications', 'professionals.review', 'moderate-reports', null],
        ['monetization.index', 'Monétisation', 'monetization.*', 'review-collection', null],
    ] : [
        ['dashboard', 'Vue d’ensemble', 'dashboard', null, null],
        ['owner.listings.index', 'Mes annonces', ['owner.listings.*', 'owner.contact.*'], null, null],
        ['favorites.index', 'Favoris', 'favorites.*', null, null],
        ['messages.index', 'Messages', 'messages.*', null, null],
        ['professionals.edit', 'Ma vitrine', 'professionals.edit', null, null],
        ['payments.index', 'Offres et paiements', 'payments.*', null, null],
        ['appeals.index', 'Décisions et recours', 'appeals.*', null, null],
    ];
@endphp
<nav aria-label="{{ $admin ? 'Navigation administration' : 'Navigation du compte' }}" class="mb-7 flex flex-wrap gap-1 rounded-2xl border border-stone-200 bg-white p-2 sm:mb-9">
    @foreach ($links as [$route, $label, $pattern, $ability, $parameter])
        @if (! $ability || auth()->user()->can($ability))
            @php($active = request()->routeIs(...(array) $pattern))
            <a href="{{ route($route, $parameter ?? []) }}" @if ($active) aria-current="page" @endif
                @class(['rounded-lg px-3 py-2 text-sm font-semibold', 'bg-market-green text-white' => $active, 'text-stone-700 hover:bg-stone-100 hover:text-market-green' => ! $active])>{{ $label }}</a>
        @endif
    @endforeach
</nav>
