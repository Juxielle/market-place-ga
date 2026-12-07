<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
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
            <div class="flex items-center gap-4 text-sm font-semibold sm:gap-7">
                <a href="{{ route('catalog.index') }}" class="hidden text-stone-700 hover:text-market-green sm:inline">Explorer</a>
                @auth
                    <a href="{{ route('messages.index') }}" class="hidden text-stone-700 hover:text-market-green md:inline">Messages</a>
                    <a href="{{ route('dashboard') }}" class="text-stone-700 hover:text-market-green">Mon compte</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="text-stone-700 hover:text-market-green">Déconnexion</button></form>
                @else
                    <a href="{{ route('login') }}" class="text-stone-700 hover:text-market-green">Connexion</a>
                @endauth
                <a href="{{ auth()->check() ? route('owner.listings.create') : route('register') }}" class="hidden rounded-xl bg-market-green px-4 py-2.5 text-white hover:bg-market-forest sm:inline">Déposer une annonce</a>
            </div>
        </nav>
    </header>
    <main id="content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-7 sm:px-7 sm:py-10 lg:px-10">
        @if (session('status'))
            <p role="status" class="mb-6 rounded-xl bg-emerald-100 p-4 text-emerald-950">{{ session('status') }}</p>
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
