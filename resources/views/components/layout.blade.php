<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $canonicalUrl = $canonical ?? null;
        $indexable = config('marketplace.indexable') && $canonicalUrl && ! ($noindex ?? false)
            && request()->getHost() === parse_url(config('app.url'), PHP_URL_HOST);
    @endphp
    <title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name') }}</title>
    <meta name="robots" content="{{ $indexable ? 'index, follow' : 'noindex, follow' }}">
    @if ($canonicalUrl)
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:title" content="{{ $title ?? config('app.name') }}">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="fr_GA">
    @endif
    @isset($description)
        <meta name="description" content="{{ $description }}">
        <meta property="og:description" content="{{ $description }}">
    @endisset
    @isset($socialImage)
        <meta property="og:image" content="{{ $socialImage }}">
    @endisset
    @isset($structuredData)
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) !!}</script>
    @endisset
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-market-paper text-market-ink antialiased">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Aller au contenu</a>

    <header x-data="{ menu: false, search: false }" class="sticky top-0 z-40 border-b border-market-line/80 bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-[1440px] px-3 sm:px-5 lg:px-7">
            <div class="flex h-14 items-center gap-3 sm:gap-4">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 text-lg font-bold tracking-tight sm:text-xl">
                    <span aria-hidden="true" class="grid size-9 place-items-center rounded-2xl bg-market-green text-sm font-extrabold text-market-gold shadow-sm">{{ mb_strtoupper(mb_substr(config('app.name'), 0, 1)) }}</span>
                    <span class="hidden min-[380px]:inline">{{ config('app.name') }}</span>
                </a>

                <form method="get" action="{{ route('catalog.index') }}" class="group hidden min-w-0 flex-1 items-center lg:flex lg:max-w-md">
                    <div class="flex w-full items-center gap-1 rounded-full border border-market-line bg-market-paper/80 py-1 pl-4 pr-1 transition focus-within:border-market-green/50 focus-within:bg-white focus-within:shadow-sm">
                        <x-icon name="search" class="size-4 shrink-0 text-market-muted" />
                        <label for="header-query" class="sr-only">Rechercher une annonce</label>
                        <input id="header-query" type="search" name="q" maxlength="100" placeholder="Appartement, voiture, service…"
                            class="min-w-0 flex-1 bg-transparent px-2 py-2 text-sm text-market-ink outline-none placeholder:text-stone-500">
                        <button type="submit" class="grid size-9 shrink-0 place-items-center rounded-full bg-market-green text-white transition hover:bg-market-forest" aria-label="Rechercher">
                            <x-icon name="search" class="size-4" />
                        </button>
                    </div>
                </form>

                <nav aria-label="Navigation principale" class="ml-auto hidden items-center gap-1 md:flex">
                    <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.*')) aria-current="page" @endif class="market-nav-link px-3 py-2">Annonces</a>
                    <a href="{{ route('professionals.index') }}" @if (request()->routeIs('professionals.index', 'professionals.show')) aria-current="page" @endif class="market-nav-link px-3 py-2">Professionnels</a>
                    @if (auth()->user()?->hasVerifiedEmail() && ! auth()->user()?->can('access-backoffice'))
                        <a href="{{ route('messages.index') }}" @if (request()->routeIs('messages.*')) aria-current="page" @endif class="market-nav-link px-3 py-2">Messages</a>
                    @endif
                </nav>

                <div class="ml-auto flex items-center gap-1.5 md:ml-0">
                    <button type="button" @click="search = ! search" class="grid size-10 place-items-center rounded-full text-market-ink hover:bg-market-sand lg:hidden" :aria-expanded="search" aria-controls="mobile-search">
                        <span class="sr-only">Rechercher</span>
                        <x-icon name="search" class="size-5" />
                    </button>

                    @auth
                        @can('access-backoffice')
                            <a href="{{ route('backoffice') }}" class="hidden size-10 place-items-center rounded-full bg-market-sand text-sm font-bold text-market-green hover:bg-market-gold sm:grid" title="Administration">
                                <span aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                                <span class="sr-only">Administration</span>
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="hidden size-10 place-items-center rounded-full bg-market-sand text-sm font-bold text-market-green hover:bg-market-gold sm:grid" title="Mon compte">
                                <span aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                                <span class="sr-only">Mon compte</span>
                            </a>
                        @endcan
                        @can('access-backoffice')
                            @if (auth()->user()->hasVerifiedEmail())
                                <a href="{{ route('backoffice') }}" class="market-nav-link hidden px-2 py-2 text-sm xl:inline-flex">Administration</a>
                            @endif
                        @endcan
                    @else
                        <a href="{{ route('login') }}" class="market-nav-link hidden px-3 py-2 text-sm sm:inline-flex">Connexion</a>
                    @endauth

                    @cannot('access-backoffice')
                        <a href="{{ auth()->check() ? route('owner.listings.create') : route('register') }}" class="market-action">
                            <span class="hidden sm:inline">Déposer une annonce</span>
                            <span class="sm:hidden">Déposer</span>
                        </a>
                    @endcannot

                    <button type="button" @click="menu = ! menu" class="grid size-10 place-items-center rounded-full text-market-ink hover:bg-market-sand md:hidden" :aria-expanded="menu" aria-controls="mobile-menu">
                        <span class="sr-only">Ouvrir le menu</span>
                        <x-icon name="menu" class="size-5" />
                    </button>
                </div>
            </div>

            <div id="mobile-search" x-show="search" x-cloak class="pb-3 lg:hidden">
                <form method="get" action="{{ route('catalog.index') }}" class="flex items-center gap-2 rounded-2xl border border-market-line bg-market-paper p-1.5">
                    <label for="mobile-query" class="sr-only">Rechercher une annonce</label>
                    <input id="mobile-query" type="search" name="q" maxlength="100" placeholder="Que recherchez-vous ?" class="market-input border-0 bg-transparent shadow-none focus:ring-0">
                    <button type="submit" class="market-action shrink-0">Rechercher</button>
                </form>
            </div>

            <nav id="mobile-menu" x-show="menu" x-cloak aria-label="Menu mobile" class="border-t border-market-line py-3 md:hidden">
                <ul class="grid gap-1 text-sm font-semibold">
                    <li><a href="{{ route('catalog.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-market-paper"><x-icon name="search" class="size-4 text-market-muted" /> Toutes les annonces</a></li>
                    <li><a href="{{ route('professionals.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-market-paper"><x-icon name="briefcase" class="size-4 text-market-muted" /> Professionnels</a></li>
                    @auth
                        @can('access-backoffice')
                            <li><a href="{{ route('backoffice') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-market-paper"><x-icon name="shield-check" class="size-4 text-market-muted" /> Administration</a></li>
                        @else
                            <li><a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-market-paper"><x-icon name="user" class="size-4 text-market-muted" /> Mon compte</a></li>
                            @if (auth()->user()->hasVerifiedEmail())
                                <li><a href="{{ route('messages.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-market-paper"><x-icon name="chat" class="size-4 text-market-muted" /> Messages</a></li>
                            @endif
                        @endcan
                        <li>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left hover:bg-market-paper"><x-icon name="arrow-left" class="size-4 text-market-muted" /> Déconnexion</button>
                            </form>
                        </li>
                    @else
                        <li><a href="{{ route('login') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-market-paper"><x-icon name="user" class="size-4 text-market-muted" /> Connexion</a></li>
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    @php
        $workspace = auth()->user()?->hasVerifiedEmail()
            && (request()->is('mon-compte', 'mon-compte/*', 'administration', 'administration/*') || request()->routeIs('messages.*'));
    @endphp
    <main id="content" class="mx-auto w-full max-w-[1440px] flex-1 px-3 py-3 sm:px-5 sm:py-4 lg:px-7">
        @if (session('status'))
            <p role="status" class="mb-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">{{ session('status') }}</p>
        @endif
        @if (isset($errors) && $errors->any())
            <div role="alert" class="mb-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
                <p class="font-semibold">Vérifiez les informations saisies.</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach (array_unique($errors->all()) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($workspace)
            <div class="grid gap-4 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-5">
                <x-workspace-nav />
                <div class="min-w-0">{{ $slot }}</div>
            </div>
        @else
            {{ $slot }}
        @endif
    </main>

    <footer class="mt-5 border-t border-market-line bg-white">
        <div class="mx-auto max-w-[1440px] px-3 py-6 sm:px-5 lg:px-7">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-bold tracking-tight">
                        <span aria-hidden="true" class="grid size-9 place-items-center rounded-2xl bg-market-green text-sm font-extrabold text-market-gold">{{ mb_strtoupper(mb_substr(config('app.name'), 0, 1)) }}</span>
                        {{ config('app.name') }}
                    </a>
                    <p class="mt-3 max-w-xs text-sm leading-6 text-market-muted">Les annonces locales, vérifiées et proches de chez vous à Libreville, Akanda et Owendo.</p>
                    <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-market-paper px-3 py-1.5 text-xs font-semibold text-market-green"><x-icon name="map-pin" class="size-3.5" /> Gabon · XAF</p>
                </div>
                <div>
                    <h2 class="market-label">Explorer</h2>
                    <ul class="mt-3 grid gap-2 text-sm text-stone-700">
                        <li><a href="{{ route('catalog.index') }}" class="hover:text-market-green hover:underline">Toutes les annonces</a></li>
                        <li><a href="{{ route('catalog.category', 'immobilier') }}" class="hover:text-market-green hover:underline">Immobilier</a></li>
                        <li><a href="{{ route('catalog.category', 'vehicules') }}" class="hover:text-market-green hover:underline">Véhicules</a></li>
                        <li><a href="{{ route('catalog.category', 'services') }}" class="hover:text-market-green hover:underline">Services</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="market-label">Publier et vendre</h2>
                    <ul class="mt-3 grid gap-2 text-sm text-stone-700">
                        @can('access-backoffice')
                            <li><a href="{{ route('backoffice') }}" class="hover:text-market-green hover:underline">Administration</a></li>
                            <li><a href="{{ route('professionals.index') }}" class="hover:text-market-green hover:underline">Annuaire des professionnels</a></li>
                        @else
                            <li><a href="{{ auth()->check() ? route('owner.listings.create') : route('register') }}" class="hover:text-market-green hover:underline">Déposer une annonce</a></li>
                            <li><a href="{{ auth()->check() ? route('professionals.edit') : route('register') }}" class="hover:text-market-green hover:underline">Créer une vitrine</a></li>
                            <li><a href="{{ route('professionals.index') }}" class="hover:text-market-green hover:underline">Annuaire des professionnels</a></li>
                            <li><a href="{{ route('payments.index') }}" class="hover:text-market-green hover:underline">Promouvoir une annonce</a></li>
                        @endcan
                    </ul>
                </div>
                <div>
                    <h2 class="market-label">Confiance</h2>
                    <ul class="mt-3 grid gap-2 text-sm text-stone-700">
                        <li class="flex items-start gap-2"><x-icon name="shield-check" class="mt-0.5 size-4 shrink-0 text-market-green" /> Annonces collectées avec accord</li>
                        <li class="flex items-start gap-2"><x-icon name="chat" class="mt-0.5 size-4 shrink-0 text-market-green" /> Contact direct par WhatsApp</li>
                        <li class="flex items-start gap-2"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-market-green" /> Communes et quartiers du Gabon</li>
                    </ul>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-market-line pt-5 text-xs text-market-muted">
                <p>© {{ date('Y') }} {{ config('app.name') }}. Tous droits réservés.</p>
                <p>Fait pour le Gabon · Prix en FCFA</p>
            </div>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
