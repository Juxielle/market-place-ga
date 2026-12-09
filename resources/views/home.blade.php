<x-layout :canonical="route('home')" description="Explorez les annonces de vente, de location et de services au Gabon.">
    <section class="relative isolate overflow-hidden rounded-3xl bg-market-green text-white lg:grid lg:grid-cols-2">
        <div class="relative z-10 px-6 py-8 sm:px-11 sm:py-12 lg:px-12 lg:py-12">
            <p class="mb-4 text-xs font-bold tracking-widest text-market-gold uppercase">Libreville · Akanda · Owendo</p>
            <h1 class="max-w-xl text-4xl leading-[1.03] font-bold tracking-[-0.055em] sm:text-[3.4rem]">La marketplace<br class="hidden sm:block"> près de chez vous.</h1>
            <p class="mt-4 max-w-md text-base leading-relaxed text-emerald-50/90">Trouvez un logement, un véhicule, un objet ou un service au Gabon.</p>
            <form method="get" action="{{ route('catalog.index') }}" class="mt-6 flex flex-wrap items-center gap-2 rounded-xl bg-white p-1.5 text-market-ink">
                <label for="home-query" class="sr-only">Rechercher une annonce</label>
                <input id="home-query" type="search" name="q" maxlength="100" placeholder="Que recherchez-vous ?" class="min-w-0 flex-1 rounded-lg px-2.5 py-2.5 text-sm placeholder:text-stone-600 sm:px-3">
                <button class="rounded-lg bg-market-gold px-3 py-2.5 text-sm font-bold text-market-ink hover:bg-amber-200 sm:px-4">Rechercher</button>
            </form>
            <a class="mt-5 inline-block text-sm font-semibold text-white underline decoration-white/45 underline-offset-4 sm:hidden" href="{{ auth()->check() ? route('owner.listings.create') : route('register') }}">Déposer une annonce</a>
        </div>
        <img src="{{ asset('images/marketplace/gabon-waterfront.webp') }}" alt="" width="1200" height="800" fetchpriority="high"
            class="h-44 w-full object-cover object-[center_54%] sm:h-60 lg:absolute lg:inset-y-0 lg:right-0 lg:h-full lg:w-1/2">
    </section>

    @if ($categories->isNotEmpty())
        <section class="mt-8 sm:mt-10">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-2xl font-bold tracking-tight sm:text-[1.7rem]">Explorer par catégorie</h2>
                <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-market-green underline decoration-market-green/30 underline-offset-4 hover:decoration-current">Tout le catalogue <span aria-hidden="true">↗</span></a>
            </div>
            <ul class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('catalog.category', $category->slug) }}" class="group flex h-full items-center gap-2.5 rounded-xl border border-stone-200 bg-white p-2.5 text-sm font-semibold hover:border-market-green/35 hover:shadow-sm">
                            @if (in_array($category->slug, ['immobilier', 'vehicules', 'produits', 'services', 'livraison-proximite', 'location-equipements'], true))
                                <img src="{{ asset('images/marketplace/'.$category->slug.'.webp') }}" alt="" width="96" height="96" loading="lazy" decoding="async" class="size-11 shrink-0 rounded-lg object-cover">
                            @endif
                            <span class="leading-tight">{{ $category->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($advertisement)
        <aside class="mt-8 rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-700">Publicité · {{ $advertisement->advertiser }}</p>
            <h2 class="text-xl font-semibold">{{ $advertisement->title }}</h2>
            <form class="mt-3" method="post" action="{{ route('advertising.click', $advertisement->reference) }}">
                @csrf
                <button class="font-semibold underline" type="submit">Visiter le site de l’annonceur</button>
            </form>
        </aside>
    @endif
    @if ($sponsored->isNotEmpty())
        <section class="mt-9" aria-label="Annonces sponsorisées">
            <h2 class="text-2xl font-bold">Annonces sponsorisées</h2>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                @foreach ($sponsored as $listing)<x-listing-card :listing="$listing" />@endforeach
            </div>
        </section>
    @endif
    <section class="mt-9 sm:mt-11">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Annonces récentes</h2>
            <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-market-green underline decoration-market-green/30 underline-offset-4 hover:decoration-current">Voir toutes les annonces <span aria-hidden="true">↗</span></a>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
            @forelse ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @empty
                <p class="col-span-full rounded-xl border border-stone-200 bg-white p-5 text-stone-700">Les premières annonces apparaîtront ici après publication.</p>
            @endforelse
        </div>
    </section>
</x-layout>
