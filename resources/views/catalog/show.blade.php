@php
    $isDemo = str_starts_with($listing->title, '[Démo] ');
    $displayTitle = $isDemo ? substr($listing->title, strlen('[Démo] ')) : $listing->title;
    $canonical = route('catalog.show', $listing->reference);
    $offerText = $listing->description;
    if ($listing->isHouseRental() && (! $isDemo || blank($offerText))) {
        $offerText = ($listing->rental_details['kind'] ?? 'Logement').' à louer à '.$listing->location->displayName().'.';
        if (filled($listing->rental_details['terms'] ?? null)) {
            $offerText .= ' Modalités de location : '.$listing->rental_details['terms'];
        }
    }
    $description = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($offerText), 155);
    $cover = $listing->images->first();
    $detailGroups = $listing->detailGroups();
    $profile = $listing->detailProfile();
    $houseRental = $profile === 'house';
    $rentalPhones = $profile && $listing->owner_id ? ($listing->rental_phones ?? []) : [];
    $demoContacts = $houseRental && $isDemo && $listing->owner_id === null ? ($listing->rental_phones ?? []) : [];
    if (! $houseRental) {
        $rentalPhones = array_intersect_key($rentalPhones, ['phone_1' => true]);
    }
    $photos = $listing->images->map(fn ($image) => route('catalog.photo', [$listing->reference, $image->reference, 'display']))->values();
    $socialImage = $photos->first();
    $structuredData = $isDemo ? null : array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $displayTitle,
        'description' => $description,
        'url' => $canonical,
        'image' => $photos->all(),
    ]);
    $owner = $listing->owner;
    $verifiedPro = $owner?->professionalProfile?->verified_at;
    $hasContact = $whatsapp || $listing->owner_id || $rentalPhones || $demoContacts;
@endphp
<x-layout :title="$displayTitle" :canonical="$canonical" :description="$description"
    :social-image="$socialImage" :structured-data="$structuredData" :noindex="$isDemo">
    <nav aria-label="Fil d’Ariane" class="mb-3 hidden flex-wrap items-center gap-2 text-xs md:flex text-market-muted">
        <a class="hover:text-market-green hover:underline" href="{{ route('catalog.index') }}">Annonces</a>
        <x-icon name="chevron-right" class="size-3 text-market-muted/60" />
        <a class="hover:text-market-green hover:underline" href="{{ route('catalog.category', $listing->category->parent->slug) }}">{{ $listing->category->parent->name }}</a>
        <x-icon name="chevron-right" class="size-3 text-market-muted/60" />
        <a class="hover:text-market-green hover:underline" href="{{ route('catalog.category', $listing->category->slug) }}">{{ $listing->category->name }}</a>
    </nav>

    <article class="space-y-4">
        <div class="offer-layout md:rounded-3xl md:border md:border-market-line md:bg-white md:p-4 md:shadow-[0_4px_18px_#17282408] xl:p-5">
            @include('catalog.gallery')

            <div class="offer-info min-w-0">
                <header>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-bold text-market-green">
                            <x-icon :name="match ($listing->transaction_type) { 'rental' => 'key', 'service' => 'wrench', default => 'badge-check' }" class="size-3.5" />
                            {{ \App\Models\Listing::TYPES[$listing->transaction_type] }}
                        </span>
                        @if ($isDemo)
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-900"><span class="max-sm:hidden">Annonce de démonstration</span><span class="sm:hidden">Démo</span></span>
                        @endif
                        @if ($listing->owner_id === null && $listing->collectionRecord)
                            <span class="rounded-full bg-market-sand px-2 py-0.5 text-xs font-bold text-market-green">Annonce collectée</span>
                        @endif
                        <button type="button" x-data="{ copied: false, legacyCopy(url) { const field = document.createElement('textarea'); field.value = url; field.style.position = 'fixed'; field.style.opacity = '0'; document.body.appendChild(field); field.select(); try { document.execCommand('copy'); } catch (error) {} field.remove(); }, share() { const url = window.location.href; const done = () => { this.copied = true; setTimeout(() => this.copied = false, 1800); }; if (navigator.clipboard?.writeText) { navigator.clipboard.writeText(url).then(done, () => { this.legacyCopy(url); done(); }); } else { this.legacyCopy(url); done(); } } }"
                            @click="share()"
                            class="ml-auto inline-flex items-center gap-1.5 rounded-lg px-1 py-1 text-xs font-semibold text-market-green hover:bg-market-paper">
                            <x-icon name="share" class="size-4" />
                            <span x-show="! copied">Partager</span>
                            <span x-show="copied" x-cloak class="text-market-green" role="status">Lien copié</span>
                        </button>
                    </div>
                    <h1 class="mt-1 break-words text-xl font-bold leading-tight tracking-tight md:mt-2 md:text-2xl xl:text-[1.75rem]">{{ $displayTitle }}</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 text-xs text-market-muted">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-market-ink"><x-icon name="map-pin" class="size-4 text-market-green" /> {{ $listing->location->displayName() }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-emerald-500 ring-2 ring-emerald-100"></span>Disponible</span>
                    </div>
                </header>

                <section aria-labelledby="listing-price" class="my-2 flex flex-wrap items-baseline gap-x-2 border-y border-market-line py-1.5 md:my-3 md:py-2.5">
                    <h2 id="listing-price" class="text-xs font-medium text-market-muted md:w-full">{{ \App\Models\ListingDetails::PRICES[$profile] ?? 'Prix' }}</h2>
                    @if ($profile === 'product' && isset($listing->rental_details['previous_price']))
                        <del class="text-market-muted">{{ number_format($listing->rental_details['previous_price'], 0, ',', ' ') }} FCFA</del>
                    @endif
                    <p class="break-words text-2xl font-extrabold tracking-tight text-emerald-800 md:text-3xl">{{ $listing->priceLabel() }}@if ($houseRental && $listing->price !== null)<span class="text-base font-semibold text-market-muted"> / mois</span>@endif</p>
                    @if (! $profile && $listing->negotiable)<p class="mt-1 inline-flex rounded-full bg-market-sand px-2.5 py-1 text-xs font-semibold text-market-green">Prix négociable</p>@endif
                </section>

                @include('catalog.detail-groups')

                <section class="mt-2 border-t border-market-line pt-2 md:mt-3 md:pt-3" aria-labelledby="listing-description"
                    x-data="{ expanded: false, clipped: false, measure() { if (!this.expanded) this.clipped = this.$refs.text.scrollHeight > this.$refs.text.clientHeight + 1 } }"
                    x-init="$nextTick(() => measure())" @resize.window.debounce="measure()">
                    <div class="flex items-center justify-between">
                        <h2 id="listing-description" class="flex items-center gap-2 font-bold tracking-tight"><x-icon name="document" class="size-4 text-market-green" /> Description</h2>
                        <button type="button" x-cloak x-show="clipped" @click="expanded = !expanded" :aria-expanded="expanded"
                            aria-controls="offer-text" class="market-link text-xs" x-text="expanded ? 'Réduire' : 'Lire la suite'"></button>
                    </div>
                    <p id="offer-text" x-ref="text" :class="{ 'offer-excerpt': !expanded }" class="mt-1 whitespace-pre-line break-words text-sm leading-5 text-stone-700 md:leading-relaxed">{{ $offerText }}</p>
                </section>
            </div>

            <aside id="contact" class="offer-contact min-w-0 scroll-mt-20 rounded-2xl border border-[#dbe7df] bg-[#f5f9f6] p-4" aria-labelledby="listing-seller">
                <section>
                    <h2 id="listing-seller" class="market-eyebrow mb-4">Annonceur</h2>
                    <div class="flex items-start gap-2.5">
                        <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-full bg-market-green text-lg font-bold text-market-gold">
                            @if ($owner)
                                {{ mb_strtoupper(mb_substr($owner->name, 0, 1)) }}
                            @else
                                <x-icon name="shield-check" class="size-6" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="font-bold">{{ $owner?->name ?? 'Équipe de collecte' }}</p>
                            <p class="mt-0.5 text-sm text-market-muted">
                                @if ($verifiedPro)
                                    Professionnel vérifié
                                @elseif ($owner)
                                    Annonceur particulier
                                @else
                                    Annonce vérifiée avec l’accord du propriétaire
                                @endif
                            </p>
                            @if ($owner?->created_at)
                                <p class="mt-1 text-xs text-market-muted">Compte ouvert en {{ $owner->created_at->timezone(config('marketplace.timezone'))->format('m/Y') }}</p>
                            @endif
                        </div>
                    </div>
                </section>
                <ul class="mt-4 grid gap-2.5 border-t border-market-green/10 pt-4 text-[0.8125rem] text-market-green">
                    <li class="flex items-center gap-2"><x-icon name="shield-check" class="size-4 text-market-green" /> Coordonnées protégées</li>
                    <li class="flex items-center gap-2"><x-icon name="chat" class="size-4 text-market-green" /> Échange via la plateforme</li>
                </ul>
                @error('body')<p role="alert" class="mt-4 text-sm text-red-800">{{ $message }}</p>@enderror

                @if ($demoContacts)
                    <section aria-label="Coordonnées fictives" class="mt-3 rounded-xl border border-market-line bg-market-paper p-3">
                        <h3 class="mb-2 text-xs font-bold tracking-wide text-market-muted uppercase">Coordonnées fictives</h3>
                        @include('catalog.phones')
                    </section>
                @endif

                @if ($whatsapp || $listing->owner_id || auth()->check())
                    <div class="mt-3 grid gap-2 border-t border-market-line pt-3 [&_button]:w-full [&_a]:w-full">
                        @if ($rentalPhones)
                            @include('catalog.phones')
                        @endif
                        @if ($whatsapp)
                            <form method="post" action="{{ route('catalog.whatsapp', $listing->reference) }}">
                                @csrf
                                <x-button type="submit"><x-icon name="whatsapp" class="size-5" /> Contacter sur WhatsApp</x-button>
                            </form>
                        @endif
                        @auth
                            @cannot('access-backoffice')
                                @if ($listing->owner_id && auth()->id() !== $listing->owner_id)
                                    <form method="post" action="{{ route('messages.start', $listing->reference) }}">
                                        @csrf
                                        <x-button type="submit"><x-icon name="chat" class="size-5" /> Envoyer un message</x-button>
                                    </form>
                                @endif
                                @if ($claimable && auth()->user()->hasVerifiedEmail())
                                    <form method="post" action="{{ route('collection.claim', $listing->reference) }}">
                                        @csrf
                                        <button class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-market-line px-4 py-2.5 text-sm font-semibold hover:border-market-green hover:bg-market-paper">Revendiquer cette annonce</button>
                                    </form>
                                @endif
                                <form method="post" action="{{ route($favorite ? 'favorites.destroy' : 'favorites.store', $listing->reference) }}">
                                    @csrf
                                    @method($favorite ? 'DELETE' : 'PUT')
                                    <button class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-market-line px-4 py-2.5 text-sm font-semibold hover:border-market-green hover:bg-market-paper">
                                        <x-icon :name="$favorite ? 'heart-filled' : 'heart'" class="size-4 {{ $favorite ? 'text-rose-600' : '' }}" />
                                        {{ $favorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}
                                    </button>
                                </form>
                            @endcannot
                        @else
                            @if ($listing->owner_id || $hasContact)
                                <a class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-market-line px-4 py-2.5 text-sm font-semibold hover:border-market-green hover:bg-market-paper" href="{{ route('login') }}">
                                    <x-icon name="user" class="size-4" /> Se connecter pour envoyer un message
                                </a>
                            @endif
                        @endauth
                        <p class="flex items-start gap-2 text-[0.7rem] leading-4 text-market-muted">
                            <x-icon name="lock" class="mt-0.5 size-3.5 shrink-0" /> Votre numéro reste privé. Le contact WhatsApp n’est transmis qu’après votre accord.
                        </p>
                    </div>
                @endif
            </aside>
        </div>

        @if (auth()->user()?->hasVerifiedEmail() && auth()->id() !== $listing->owner_id && ! auth()->user()?->can('access-backoffice'))
            <details class="rounded-2xl border border-market-line bg-white p-4">
                <summary class="cursor-pointer text-sm font-semibold text-market-muted hover:text-market-green">Signaler cette annonce</summary>
                @include('moderation.errors')
                <form method="post" action="{{ route('content.report', $listing->reference) }}" class="mt-3 grid max-w-lg gap-3">
                    @csrf
                    <label class="grid gap-1 text-sm font-semibold">Objet du signalement
                        <select name="target" class="market-input">
                            <option value="listing">Annonce</option>
                            @if ($listing->owner_id)<option value="user">Compte du vendeur</option>@endif
                        </select>
                    </label>
                    <x-field name="reason" label="Motif" required minlength="5" maxlength="500" />
                    <x-button type="submit">Envoyer le signalement</x-button>
                </form>
            </details>
        @endif

        @if ($similar->isNotEmpty())
            <section aria-labelledby="similar-listings" class="border-t border-market-line pt-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="market-eyebrow">À découvrir</p>
                        <h2 id="similar-listings" class="mt-1 text-2xl font-bold tracking-tight">Annonces similaires</h2>
                    </div>
                    <a href="{{ route('catalog.category', $listing->category->slug) }}" class="market-link text-sm">Tout voir <span aria-hidden="true">→</span></a>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-x-3 gap-y-7 sm:gap-x-5 lg:grid-cols-3">
                    @foreach ($similar as $item)
                        <x-listing-card :listing="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        <p class="break-all border-t border-market-line pt-4 text-xs text-market-muted">Publiée le {{ $listing->published_at->timezone(config('marketplace.timezone'))->format('d/m/Y') }} · Réf. {{ $listing->reference }}</p>
    </article>

    @if ($hasContact)
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-market-line bg-white/95 px-4 py-1.5 shadow-[0_-8px_30px_-18px_#17282440] backdrop-blur lg:hidden">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3">
                <p class="text-base font-extrabold">{{ $listing->priceLabel() }}@if ($houseRental && $listing->price !== null)<span class="text-xs font-semibold text-market-muted"> / mois</span>@endif</p>
                <a href="#contact" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-market-green px-5 text-sm font-bold text-white hover:bg-market-forest">
                    <x-icon name="chat" class="size-4" /> Contacter
                </a>
            </div>
        </div>
        <div class="h-20 lg:hidden" aria-hidden="true"></div>
    @endif
</x-layout>
