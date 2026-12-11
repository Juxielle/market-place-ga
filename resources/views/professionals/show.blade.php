<x-layout :title="$profile->name" :canonical="route('professionals.show', $profile->reference)"
    :description="\Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($profile->description ?? ''), 155)"
    :social-image="$profile->logo_path ? route('professionals.logo', $profile->reference) : null" :noindex="request()->has('page')">
    <nav aria-label="Fil d’Ariane" class="mb-4 flex flex-wrap items-center gap-2 text-sm text-market-muted">
        <a class="hover:text-market-green hover:underline" href="{{ route('home') }}">Accueil</a>
        <span aria-hidden="true">/</span>
        <a class="hover:text-market-green hover:underline" href="{{ route('professionals.index') }}">Professionnels</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-market-ink">{{ $profile->name }}</span>
    </nav>

    <header class="overflow-hidden rounded-[2rem] border border-market-line bg-white">
        <div class="h-24 bg-gradient-to-r from-market-green via-market-forest to-[#245a47] sm:h-28"></div>
        <div class="px-5 pb-6 sm:px-8">
            <div class="-mt-10 flex flex-wrap items-end justify-between gap-4">
                <div class="flex min-w-0 items-end gap-4">
                    @if ($profile->logo_path)
                        <img class="size-24 rounded-3xl border-4 border-white bg-white object-contain shadow-md sm:size-28" src="{{ route('professionals.logo', $profile->reference) }}" alt="Logo de {{ $profile->name }}">
                    @else
                        <span aria-hidden="true" class="grid size-24 place-items-center rounded-3xl border-4 border-white bg-market-sand text-3xl font-bold text-market-green shadow-md sm:size-28">{{ mb_strtoupper(mb_substr($profile->name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0 pb-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($profile->verified_at)
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900"><x-icon name="badge-check" class="size-3.5" /> Professionnel vérifié</span>
                            @endif
                            @if ($premium)<span class="rounded-full bg-market-gold px-2.5 py-1 text-xs font-bold text-market-ink">Vitrine premium</span>@endif
                        </div>
                        <h1 class="mt-1 break-words text-3xl font-bold tracking-tight sm:text-4xl">{{ $profile->name }}</h1>
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-market-muted"><x-icon name="map-pin" class="size-4 text-market-green" /> Zone d’intervention · {{ $profile->location->name }}</p>
                    </div>
                </div>
                @if (auth()->id() === $profile->user_id && ! auth()->user()->can('access-backoffice'))
                    <a class="market-chip" href="{{ route('professionals.edit') }}"><x-icon name="wrench" class="size-4" /> Modifier ma vitrine</a>
                @endif
            </div>
        </div>
    </header>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-start">
        <section class="rounded-3xl border border-market-line bg-white p-5 shadow-sm sm:p-7">
            <h2 class="text-xl font-bold">À propos</h2>
            <p class="mt-3 whitespace-pre-wrap break-words leading-7 text-stone-800">{{ $profile->description }}</p>
        </section>
        <aside class="rounded-3xl border border-market-line bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold">Contact</h2>
            <ul class="mt-3 grid gap-3 text-sm">
                <li class="flex items-center gap-2 text-market-muted"><x-icon name="map-pin" class="size-4 text-market-green" /> {{ $profile->location->name }}</li>
                @if ($profile->public_email)
                    <li><a class="inline-flex items-center gap-2 font-semibold text-market-green hover:underline" href="mailto:{{ $profile->public_email }}"><x-icon name="chat" class="size-4" /> {{ $profile->public_email }}</a></li>
                @endif
                <li class="flex items-start gap-2 text-xs text-market-muted"><x-icon name="shield-check" class="mt-0.5 size-4 shrink-0 text-market-green" /> Les coordonnées personnelles ne sont jamais publiées.</li>
            </ul>
        </aside>
    </div>

    <section class="mt-8" aria-labelledby="professional-listings">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 id="professional-listings" class="text-2xl font-bold tracking-tight">Annonces</h2>
            <a href="{{ route('catalog.index') }}" class="market-link text-sm">Tout le catalogue <span aria-hidden="true">→</span></a>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-x-3 gap-y-7 sm:gap-x-5 lg:grid-cols-3">
            @forelse ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @empty
                <p class="col-span-full rounded-3xl border border-dashed border-market-line bg-white p-6 text-sm text-market-muted">Aucune annonce en cours.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $listings->links() }}</div>
    </section>
</x-layout>
