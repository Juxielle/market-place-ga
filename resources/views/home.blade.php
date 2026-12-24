<x-layout :canonical="route('home')" description="Annonces au Gabon pour louer une maison ou une voiture, acheter un bien ou trouver un artisan près de chez vous.">
    <section class="relative isolate overflow-hidden rounded-3xl bg-market-forest text-white">
        <img src="{{ asset('images/marketplace/gabon-waterfront.webp') }}" alt="" width="1200" height="800" fetchpriority="high"
            class="absolute inset-0 h-full w-full object-cover object-[center_54%]">
        <div class="absolute inset-0 bg-linear-to-r from-market-forest via-market-forest/75 to-market-forest/55 sm:to-market-forest/15"></div>
        <div class="relative px-3 py-3 sm:px-6 sm:py-5 lg:px-8">
            <p class="flex items-center gap-2 text-sm font-semibold text-market-gold">
                <x-icon name="map-pin" class="size-4" /> Gabon
            </p>
            <h1 class="mt-1 text-xl font-bold tracking-tight sm:text-4xl">Les annonces près de chez vous</h1>
            <p class="mt-1 hidden max-w-xl text-sm text-white sm:block sm:text-base">Louez un logement ou un véhicule, achetez un bien ou trouvez un artisan.</p>
            <form method="get" action="{{ route('catalog.index') }}" class="mt-3 max-w-5xl">
                <fieldset class="flex w-fit max-w-full rounded-t-2xl bg-market-forest/90">
                    <legend class="sr-only">Type de transaction</legend>
                    @foreach (['' => 'Tout', 'rental' => 'Louer', 'sale' => 'Acheter', 'service' => 'Services'] as $type => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="transaction" value="{{ $type }}" class="peer sr-only" @checked($loop->first)>
                            <span class="block rounded-t-xl px-2 py-3 text-xs font-bold peer-checked:bg-white peer-checked:text-market-green peer-focus-visible:ring-2 peer-focus-visible:ring-market-gold sm:px-5 sm:text-sm">{{ $label }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <div class="rounded-b-2xl rounded-tr-2xl bg-white p-2 text-market-ink shadow-xl sm:p-3">
                    <div class="grid grid-cols-2 gap-1 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center">
                        <label class="col-span-2 md:col-span-1 min-w-0 grid gap-0.5 focus-within:ring-2 focus-within:ring-market-green rounded-2xl px-3 py-1.5 hover:bg-market-paper">
                            <span class="market-label">Mots-clés</span>
                            <input type="search" name="q" maxlength="100" placeholder="Maison, voiture, perceuse…"
                                class="min-w-0 bg-transparent p-0 text-sm font-semibold text-market-ink outline-none placeholder:font-normal placeholder:text-stone-500">
                        </label>
                        <label class="min-w-0 grid gap-0.5 focus-within:ring-2 focus-within:ring-market-green rounded-2xl px-3 py-1.5 hover:bg-market-paper sm:border-l sm:border-market-line">
                            <span class="market-label">Catégorie</span>
                            <select name="category" class="min-w-0 border-0 bg-transparent p-0 text-sm font-semibold text-market-ink outline-none">
                                <option value="">Toutes</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="min-w-0 grid gap-0.5 focus-within:ring-2 focus-within:ring-market-green rounded-2xl px-3 py-1.5 hover:bg-market-paper sm:border-l sm:border-market-line">
                            <span class="market-label">Commune</span>
                            <select name="commune" class="min-w-0 border-0 bg-transparent p-0 text-sm font-semibold text-market-ink outline-none">
                                <option value="">Toutes</option>
                                @foreach ($communes as $commune)
                                    <option value="{{ $commune->slug }}">{{ $commune->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="col-span-2 md:col-span-1 mt-1 inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-market-green px-5 text-sm font-bold text-white transition hover:bg-market-forest md:mt-0" aria-label="Lancer la recherche">
                            <x-icon name="search" class="size-5" />
                            <span>Rechercher</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    @php
        $activeSlugs = $categories->pluck('slug')->merge($categories->flatMap->children->pluck('slug'));
        $rentals = collect(['maisons' => 'Maisons à louer', 'appartements' => 'Appartements à louer', 'vehicules' => 'Véhicules à louer'])->only($activeSlugs);
        $trades = collect(['plomberie' => 'Plomberie', 'electricite' => 'Électricité', 'menuiserie' => 'Menuiserie', 'outillage' => 'Louer un outil'])->only($activeSlugs);
    @endphp
    <nav aria-label="Recherches rapides" class="hide-scrollbar mt-2 flex items-center gap-2 overflow-x-auto whitespace-nowrap py-1 [&>a]:shrink-0">
        @foreach ($rentals as $slug => $label)
            <a class="market-chip" href="{{ route('catalog.index', ['category' => $slug, 'transaction' => 'rental']) }}">{{ $label }}</a>
        @endforeach
        <a class="market-chip" href="{{ route('catalog.index', ['transaction' => 'sale']) }}">Biens à vendre</a>
        @if ($trades->isNotEmpty())
            <a class="market-chip" href="#bricolage">Bricolage et travaux ↓</a>
        @endif
    </nav>

    @if ($categories->isNotEmpty())
        <section class="mt-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="mt-1 text-lg font-bold tracking-tight sm:text-2xl">Par catégorie</h2>
                </div>
                <a href="{{ route('catalog.index') }}" class="market-link text-xs sm:text-sm">Tout le catalogue <span aria-hidden="true">→</span></a>
            </div>
            <ul class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-6">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('catalog.category', $category->slug) }}" class="group flex h-full flex-col gap-2.5 transition hover:-translate-y-0.5 hover:text-market-green">
                            @if (in_array($category->slug, ['immobilier', 'vehicules', 'produits', 'services', 'livraison-proximite', 'location-equipements'], true))
                                <img src="{{ asset('images/marketplace/'.$category->slug.'.webp') }}" alt="" width="192" height="128" loading="lazy" decoding="async" class="aspect-[2/1] h-auto w-full rounded-2xl object-cover">
                            @else
                                <span class="grid aspect-[4/3] w-full place-items-center rounded-xl bg-market-sand text-market-green"><x-icon name="grid" class="size-7" /></span>
                            @endif
                            <span class="flex items-center justify-between gap-1 px-1 text-sm leading-tight font-bold">
                                {{ $category->name }}
                                <x-icon name="arrow-right" class="hidden size-4 shrink-0 text-market-muted sm:block transition group-hover:translate-x-0.5 group-hover:text-market-green" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($advertisement)
        <aside class="mt-5 flex flex-col gap-3 rounded-2xl border border-market-line bg-gradient-to-r from-[#fbf3df] to-white p-5 sm:flex-row sm:items-center sm:justify-between">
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
        <section class="mt-6" aria-label="Annonces sponsorisées">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="market-eyebrow">Mises en avant</p>
                    <h2 class="mt-1 text-lg font-bold tracking-tight sm:text-2xl">Annonces sponsorisées</h2>
                </div>
                <a href="{{ route('catalog.index') }}" class="market-link text-xs sm:text-sm">Voir le catalogue <span aria-hidden="true">→</span></a>
            </div>
            <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-4 sm:grid-cols-3 sm:gap-x-5 lg:grid-cols-4 xl:grid-cols-5">
                @foreach ($sponsored as $listing)<x-listing-card :listing="$listing" />@endforeach
            </div>
        </section>
    @endif

    <section class="mt-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="market-eyebrow">Nouveautés</p>
                <h2 class="mt-1 text-lg font-bold tracking-tight sm:text-2xl">Annonces récentes</h2>
            </div>
            <a href="{{ route('catalog.index') }}" class="market-link text-xs sm:text-sm">Voir toutes les annonces <span aria-hidden="true">→</span></a>
        </div>
        <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-4 sm:grid-cols-3 sm:gap-x-5 lg:grid-cols-4 xl:grid-cols-5">
            @forelse ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @empty
                <p class="col-span-full rounded-2xl border border-market-line bg-white p-6 text-market-muted">Les premières annonces apparaîtront ici après publication.</p>
            @endforelse
        </div>
    </section>

    @if ($trades->isNotEmpty())
        <section id="bricolage" class="mt-6 grid scroll-mt-24 overflow-hidden rounded-3xl bg-market-forest text-white sm:grid-cols-[1fr_2fr]">
            <img loading="lazy" src="{{ asset('images/marketplace/location-equipements.webp') }}" alt="" class="h-36 w-full object-cover sm:h-full sm:max-h-72">
            <div class="self-center p-6 sm:p-9">
                <h2 class="text-xl font-bold tracking-tight sm:text-2xl">Bricolage et travaux</h2>
                <p class="mt-2 text-sm leading-6 text-emerald-50">Pour une intervention à domicile, indiquez votre quartier et décrivez les travaux. Si vous les réalisez vous-même, consultez les outils à louer.</p>
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach ($trades as $slug => $label)
                        <a href="{{ route('catalog.index', ['category' => $slug, 'transaction' => $slug === 'outillage' ? 'rental' : 'service']) }}" class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2.5 text-sm font-semibold text-market-green hover:bg-market-gold">{{ $label }} <x-icon name="arrow-right" class="size-4" /></a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="mt-6 overflow-hidden rounded-[2rem] border border-market-line bg-white">
        <div class="grid gap-4 p-4 sm:p-6 lg:grid-cols-[0.9fr_1.1fr] lg:items-center lg:p-12">
            <div>
                <p class="market-eyebrow">Simple et local</p>
                <h2 class="mt-2 text-xl font-bold tracking-tight sm:text-2xl">Vous avez une offre à publier ?</h2>
                <p class="mt-2 max-w-md text-sm leading-6 text-market-muted">Précisez le prix en FCFA, le quartier et les conditions de vente, de location ou d’intervention.</p>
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

    <section class="mt-5 flex flex-col gap-4 rounded-3xl bg-market-green p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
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
