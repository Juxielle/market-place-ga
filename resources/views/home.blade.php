<x-layout :canonical="route('home')" description="Explorez les annonces de vente, de location et de services au Gabon : immobilier, véhicules, produits, services, livraison et équipements.">
    <section class="relative isolate overflow-hidden rounded-[2rem] bg-market-forest text-white">
        <img src="{{ asset('images/marketplace/gabon-waterfront.webp') }}" alt="" width="1200" height="800" fetchpriority="high"
            class="absolute inset-0 h-full w-full object-cover object-[center_54%] opacity-55">
        <div class="absolute inset-0 bg-gradient-to-r from-market-forest via-market-forest/90 to-market-forest/25"></div>
        <div class="relative max-w-3xl px-5 py-9 sm:px-10 sm:py-12 lg:px-14 lg:py-16">
            <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold tracking-[0.14em] uppercase backdrop-blur">
                <x-icon name="map-pin" class="size-3.5 text-market-gold" /> Libreville · Akanda · Owendo
            </p>
            <h1 class="mt-5 max-w-2xl text-[2.35rem] leading-[1.02] font-bold tracking-[-0.05em] sm:text-6xl">Trouvez le bon bien,<br class="hidden sm:block"> le bon service, près de chez vous.</h1>
            <p class="mt-4 max-w-lg text-base leading-relaxed text-emerald-50/90">Logement, véhicule, équipement ou coup de main : comparez les annonces locales et contactez directement les annonceurs.</p>

            <form method="get" action="{{ route('catalog.index') }}" class="mt-7 rounded-3xl bg-white p-2 text-market-ink shadow-2xl shadow-black/20 sm:mt-8">
                <div class="grid gap-1 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-center">
                    <label class="grid gap-0.5 rounded-2xl px-3.5 py-2.5 hover:bg-market-paper">
                        <span class="market-label">Rechercher</span>
                        <input type="search" name="q" maxlength="100" placeholder="Appartement, voiture, plombier…"
                            class="min-w-0 bg-transparent p-0 text-sm font-semibold text-market-ink outline-none placeholder:font-normal placeholder:text-stone-500">
                    </label>
                    <label class="grid gap-0.5 rounded-2xl px-3.5 py-2.5 hover:bg-market-paper sm:border-l sm:border-market-line">
                        <span class="market-label">Catégorie</span>
                        <select name="category" class="min-w-0 border-0 bg-transparent p-0 text-sm font-semibold text-market-ink outline-none">
                            <option value="">Toutes</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-0.5 rounded-2xl px-3.5 py-2.5 hover:bg-market-paper sm:border-l sm:border-market-line">
                        <span class="market-label">Commune</span>
                        <select name="commune" class="min-w-0 border-0 bg-transparent p-0 text-sm font-semibold text-market-ink outline-none">
                            <option value="">Toutes</option>
                            @foreach ($communes as $commune)
                                <option value="{{ $commune->slug }}">{{ $commune->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="mt-1 inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-market-green px-5 text-sm font-bold text-white transition hover:bg-market-forest sm:mt-0 sm:size-12 sm:px-0" aria-label="Lancer la recherche">
                        <x-icon name="search" class="size-5" />
                        <span class="sm:hidden">Rechercher</span>
                    </button>
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-emerald-50/70">Populaire :</span>
                <a href="{{ route('catalog.index', ['transaction' => 'rental']) }}" class="rounded-full border border-white/20 px-3 py-1.5 font-semibold text-white/90 transition hover:bg-white/10">Locations</a>
                <a href="{{ route('catalog.category', 'immobilier') }}" class="rounded-full border border-white/20 px-3 py-1.5 font-semibold text-white/90 transition hover:bg-white/10">Immobilier</a>
                <a href="{{ route('catalog.category', 'vehicules') }}" class="rounded-full border border-white/20 px-3 py-1.5 font-semibold text-white/90 transition hover:bg-white/10">Véhicules</a>
                <a href="{{ route('catalog.category', 'services') }}" class="rounded-full border border-white/20 px-3 py-1.5 font-semibold text-white/90 transition hover:bg-white/10">Services</a>
            </div>
        </div>
    </section>

    <section aria-label="Nos engagements" class="mt-4 grid gap-2.5 sm:mt-5 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-2xl border border-market-line bg-white px-4 py-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-market-green"><x-icon name="shield-check" class="size-5" /></span>
            <div><p class="text-sm font-bold">Annonces encadrées</p><p class="text-xs text-market-muted">Collecte avec accord du propriétaire</p></div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-market-line bg-white px-4 py-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-market-green"><x-icon name="chat" class="size-5" /></span>
            <div><p class="text-sm font-bold">Contact direct</p><p class="text-xs text-market-muted">Message interne ou WhatsApp</p></div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-market-line bg-white px-4 py-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-market-green"><x-icon name="map-pin" class="size-5" /></span>
            <div><p class="text-sm font-bold">Ancré au Gabon</p><p class="text-xs text-market-muted">Communes et quartiers réels</p></div>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="mt-10 sm:mt-12">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="market-eyebrow">Explorer</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Que recherchez-vous ?</h2>
                </div>
                <a href="{{ route('catalog.index') }}" class="market-link text-sm">Tout le catalogue <span aria-hidden="true">→</span></a>
            </div>
            <ul class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('catalog.category', $category->slug) }}" class="group flex h-full flex-col gap-3 rounded-2xl border border-market-line bg-white p-3 transition hover:-translate-y-0.5 hover:border-market-green/40 hover:shadow-md">
                            @if (in_array($category->slug, ['immobilier', 'vehicules', 'produits', 'services', 'livraison-proximite', 'location-equipements'], true))
                                <img src="{{ asset('images/marketplace/'.$category->slug.'.webp') }}" alt="" width="96" height="96" loading="lazy" decoding="async" class="aspect-[4/3] w-full rounded-xl object-cover">
                            @else
                                <span class="grid aspect-[4/3] w-full place-items-center rounded-xl bg-market-sand text-market-green"><x-icon name="grid" class="size-7" /></span>
                            @endif
                            <span class="flex items-center justify-between gap-1 text-sm leading-tight font-bold">
                                {{ $category->name }}
                                <x-icon name="arrow-right" class="size-4 shrink-0 text-market-muted transition group-hover:translate-x-0.5 group-hover:text-market-green" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($advertisement)
        <aside class="mt-8 flex flex-col gap-3 rounded-2xl border border-market-line bg-gradient-to-r from-[#fbf3df] to-white p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="market-label">Publicité · {{ $advertisement->advertiser }}</p>
                <h2 class="mt-1 text-lg font-bold">{{ $advertisement->title }}</h2>
            </div>
            <form method="post" action="{{ route('advertising.click', $advertisement->reference) }}">
                @csrf
                <button class="inline-flex items-center gap-2 rounded-full bg-market-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-market-forest" type="submit">Visiter le site de l’annonceur <x-icon name="external" class="size-4" /></button>
            </form>
        </aside>
    @endif

    @if ($sponsored->isNotEmpty())
        <section class="mt-10" aria-label="Annonces sponsorisées">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="market-eyebrow">Mises en avant</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Annonces sponsorisées</h2>
                </div>
                <a href="{{ route('catalog.index') }}" class="market-link text-sm">Voir le catalogue <span aria-hidden="true">→</span></a>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-x-3 gap-y-7 sm:grid-cols-3 sm:gap-x-5 lg:grid-cols-4">
                @foreach ($sponsored as $listing)<x-listing-card :listing="$listing" />@endforeach
            </div>
        </section>
    @endif

    <section class="mt-11 sm:mt-14">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="market-eyebrow">Nouveautés</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Annonces récentes</h2>
            </div>
            <a href="{{ route('catalog.index') }}" class="market-link text-sm">Voir toutes les annonces <span aria-hidden="true">→</span></a>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-x-3 gap-y-7 sm:grid-cols-3 sm:gap-x-5 lg:grid-cols-4">
            @forelse ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @empty
                <p class="col-span-full rounded-2xl border border-market-line bg-white p-6 text-market-muted">Les premières annonces apparaîtront ici après publication.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-12 overflow-hidden rounded-[2rem] border border-market-line bg-white">
        <div class="grid gap-8 p-6 sm:p-9 lg:grid-cols-[0.9fr_1.1fr] lg:items-center lg:p-12">
            <div>
                <p class="market-eyebrow">Simple et local</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Publier, échanger, conclure.</h2>
                <p class="mt-2 max-w-md text-sm leading-6 text-market-muted">Un parcours pensé pour le mobile, avec des contacts directs et des annonces suivies par l’équipe.</p>
                @can('access-backoffice')
                    <a href="{{ route('backoffice') }}" class="market-action mt-5">Accéder à l’administration <x-icon name="arrow-right" class="ml-2 size-4" /></a>
                @else
                    <a href="{{ auth()->check() ? route('owner.listings.create') : route('register') }}" class="market-action mt-5">Déposer une annonce <x-icon name="arrow-right" class="ml-2 size-4" /></a>
                @endcan
            </div>
            <ol class="grid gap-3 sm:grid-cols-3">
                <li class="rounded-2xl bg-market-paper p-4">
                    <span class="grid size-10 place-items-center rounded-xl bg-market-green text-white"><x-icon name="photo" class="size-5" /></span>
                    <h3 class="mt-3 text-sm font-bold">1. Publiez</h3>
                    <p class="mt-1 text-xs leading-5 text-market-muted">Ajoutez photos, prix et caractéristiques en quelques minutes.</p>
                </li>
                <li class="rounded-2xl bg-market-paper p-4">
                    <span class="grid size-10 place-items-center rounded-xl bg-market-green text-white"><x-icon name="chat" class="size-5" /></span>
                    <h3 class="mt-3 text-sm font-bold">2. Échangez</h3>
                    <p class="mt-1 text-xs leading-5 text-market-muted">Recevez des messages ou un contact WhatsApp, sans publier votre numéro.</p>
                </li>
                <li class="rounded-2xl bg-market-paper p-4">
                    <span class="grid size-10 place-items-center rounded-xl bg-market-green text-white"><x-icon name="check" class="size-5" /></span>
                    <h3 class="mt-3 text-sm font-bold">3. Concluez</h3>
                    <p class="mt-1 text-xs leading-5 text-market-muted">Rencontrez l’acheteur ou le locataire et finalisez en confiance.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="mt-8 flex flex-col gap-4 rounded-3xl bg-market-green p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div class="max-w-xl">
            <p class="text-xs font-bold tracking-[0.14em] text-market-gold uppercase">Professionnels</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight">Développez votre activité avec une vitrine dédiée.</h2>
            <p class="mt-1 text-sm text-emerald-50/80">Présentez vos services, votre zone d’intervention et toutes vos annonces au même endroit.</p>
        </div>
        @cannot('access-backoffice')
            <a href="{{ auth()->check() ? route('professionals.edit') : route('register') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-full bg-market-gold px-5 text-sm font-bold text-market-ink hover:bg-white">Créer ma vitrine <x-icon name="arrow-right" class="size-4" /></a>
        @endcannot
    </section>
</x-layout>
