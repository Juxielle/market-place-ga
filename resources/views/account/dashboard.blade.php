<x-layout title="Mon compte">
    <header class="workspace-hero relative isolate overflow-hidden sm:p-8">
        <div aria-hidden="true" class="absolute -top-32 right-0 -z-10 size-96 rounded-full border-[4rem] border-white/5 ring-[3rem] ring-white/5"></div>
        <div class="flex flex-wrap items-center justify-between gap-5">
            <div class="flex min-w-0 items-center gap-4">
                <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-full bg-market-gold text-2xl font-bold text-market-green ring-4 ring-white/10">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="text-xs font-bold tracking-widest text-market-gold uppercase">Mon compte</p>
                    <h1 class="mt-1 break-words">Bonjour, {{ auth()->user()->name }}</h1>
                    <p class="mt-1 break-all text-sm text-white/80">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="market-action market-action-light gap-2" href="{{ route('owner.listings.create') }}"><x-icon name="plus" class="size-4" /> Déposer une annonce</a>
                <a class="market-action gap-2 border border-white/25 bg-white/10" href="{{ route('catalog.index') }}"><x-icon name="search" class="size-4" /> Explorer</a>
            </div>
        </div>
    </header>

    <h2 class="mt-6 mb-3 text-lg font-bold tracking-tight">Mon activité</h2>
    <div class="grid gap-3 md:grid-cols-3">
        @foreach ([
            ['owner.listings.index', 'Mes annonces', 'list', $listingCount, 'bg-emerald-50 text-emerald-800'],
            ['favorites.index', 'Mes favoris', 'heart', $favoriteCount, 'bg-rose-50 text-rose-800'],
            ['messages.index', 'Messagerie', 'chat', $conversationCount, 'bg-sky-50 text-sky-800'],
        ] as [$route, $label, $icon, $count, $color])
            <a href="{{ route($route) }}" class="market-card group flex items-center gap-4 p-4 transition hover:border-market-green/40 sm:p-5">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $color }}"><x-icon :name="$icon" class="size-6" /></span>
                <span class="flex-1">
                    <span class="block text-sm font-semibold text-market-muted">{{ $label }}</span>
                    <span class="text-2xl font-bold tabular-nums">{{ $count }}</span>
                    @if ($route === 'messages.index')<span class="text-xs text-market-muted">{{ $count > 1 ? 'conversations' : 'conversation' }}</span>@endif
                </span>
                <x-icon name="arrow-right" class="size-5 text-market-green transition group-hover:translate-x-1" />
            </a>
        @endforeach
    </div>

    <h2 class="mt-6 mb-3 text-lg font-bold tracking-tight">Gérer mon compte</h2>
    <div class="grid gap-3 md:grid-cols-3">
        <x-destination-card :href="route('professionals.edit')" title="Ma vitrine professionnelle" description="Présenter votre activité, vos coordonnées et vos annonces." icon="briefcase" />
        <x-destination-card :href="route('payments.index')" title="Promotions et abonnements" description="Consulter les offres disponibles et l’historique de vos paiements." icon="cash" />
        <x-destination-card :href="route('appeals.index')" title="Décisions et recours" description="Consulter les décisions qui vous concernent et suivre vos recours." icon="shield-check" />
    </div>
</x-layout>
