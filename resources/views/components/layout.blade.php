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
    <header class="border-b border-stone-200 bg-white">
        <nav aria-label="Navigation principale" class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3.5 sm:px-7 lg:px-10">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-bold tracking-tight sm:text-xl">
                <span aria-hidden="true" class="grid size-9 place-items-center rounded-xl bg-market-green text-sm font-extrabold text-market-gold">{{ mb_strtoupper(mb_substr(config('app.name'), 0, 1)) }}</span>
                {{ config('app.name') }}
            </a>
            <div class="order-last flex w-full flex-wrap items-center gap-x-4 gap-y-2 text-sm font-semibold sm:order-none sm:w-auto sm:gap-x-6">
                <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.*')) aria-current="page" @endif class="market-nav-link">Annonces</a>
                <a href="{{ route('professionals.index') }}" @if (request()->routeIs('professionals.index', 'professionals.show')) aria-current="page" @endif class="market-nav-link">Professionnels</a>
                @if (auth()->user()?->hasVerifiedEmail())
                    <a href="{{ route('messages.index') }}" @if (request()->routeIs('messages.*')) aria-current="page" @endif class="market-nav-link">Messages</a>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm font-semibold">
                @auth
                    <a href="{{ route('dashboard') }}" class="market-nav-link">Mon compte</a>
                    @can('access-backoffice')
                        @if (auth()->user()->hasVerifiedEmail())
                            <a href="{{ route('backoffice') }}" class="market-nav-link">Administration</a>
                        @endif
                    @endcan
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="market-nav-link">Déconnexion</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="market-nav-link">Connexion</a>
                @endauth
                <a href="{{ auth()->check() ? route('owner.listings.create') : route('register') }}" class="market-action">Déposer une annonce</a>
            </div>
        </nav>
    </header>
    <main id="content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-7 sm:px-7 sm:py-10 lg:px-10">
        @if (session('status'))
            <p role="status" class="mb-6 rounded-xl bg-emerald-100 p-4 text-emerald-950">{{ session('status') }}</p>
        @endif
        @if (auth()->user()?->hasVerifiedEmail() && (request()->is('mon-compte', 'mon-compte/*', 'administration', 'administration/*') || request()->routeIs('messages.*')))
            <x-workspace-nav />
        @endif
        @if (isset($errors) && $errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
                <p class="font-semibold">Vérifiez les informations saisies.</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach (array_unique($errors->all()) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        {{ $slot }}
    </main>
    <footer class="mt-9 border-t border-stone-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-7 text-sm sm:px-7 lg:px-10">
            <a href="{{ route('home') }}" class="font-bold">{{ config('app.name') }}</a>
            <div class="flex flex-wrap gap-x-5 gap-y-2 text-stone-700">
                <a href="{{ route('catalog.index') }}" class="hover:underline">Toutes les annonces</a>
                <a href="{{ route('professionals.index') }}" class="hover:underline">Professionnels</a>
                <a href="{{ auth()->check() ? route('owner.listings.create') : route('register') }}" class="hover:underline">Déposer une annonce</a>
            </div>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
