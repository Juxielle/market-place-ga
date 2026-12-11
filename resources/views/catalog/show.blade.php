@php
    $isDemo = str_starts_with($listing->title, '[Démo] ');
    $displayTitle = $isDemo ? substr($listing->title, strlen('[Démo] ')) : $listing->title;
    $canonical = route('catalog.show', $listing->reference);
    $description = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($listing->description), 155);
    $cover = $listing->images->first();
    $attributeValues = $listing->values->pluck('value', 'category_attribute_id');
    $houseRental = $listing->isHouseRental();
    $hasRentalDetails = $houseRental && ! empty($listing->rental_details);
    $rentalPhones = $houseRental && $listing->owner_id ? ($listing->rental_phones ?? []) : [];
    $demoContacts = $houseRental && $isDemo && $listing->owner_id === null ? ($listing->rental_phones ?? []) : [];
    $characteristics = $listing->category->definitions->sortBy(fn ($definition) => $attributeValues->has($definition->id) ? 0 : 1);
    if ($houseRental) {
        $characteristics = $characteristics->filter(fn ($definition) => $attributeValues->has($definition->id));
    }
    $socialImage = $cover ? route('catalog.photo', [$listing->reference, $cover->reference, 'display']) : null;
    $structuredData = $isDemo ? null : array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $displayTitle,
        'description' => $description,
        'url' => $canonical,
        'image' => $socialImage,
    ]);
    $owner = $listing->owner;
    $verifiedPro = $owner?->professionalProfile?->verified_at;
    $hasContact = $whatsapp || $listing->owner_id || $rentalPhones || $demoContacts;
@endphp
<x-layout :title="$displayTitle" :canonical="$canonical" :description="$description"
    :social-image="$socialImage" :structured-data="$structuredData" :noindex="$isDemo">
    <nav aria-label="Fil d’Ariane" class="mb-4 flex flex-wrap items-center gap-2 text-sm text-market-muted">
        <a class="hover:text-market-green hover:underline" href="{{ route('catalog.index') }}">Annonces</a>
        <span aria-hidden="true">/</span>
        <a class="hover:text-market-green hover:underline" href="{{ route('catalog.category', $listing->category->parent->slug) }}">{{ $listing->category->parent->name }}</a>
        <span aria-hidden="true">/</span>
        <a class="hover:text-market-green hover:underline" href="{{ route('catalog.category', $listing->category->slug) }}">{{ $listing->category->name }}</a>
    </nav>

    <article class="space-y-6 sm:space-y-8">
        <header>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-market-green">
                    <x-icon :name="match ($listing->transaction_type) { 'rental' => 'key', 'service' => 'wrench', default => 'badge-check' }" class="size-3.5" />
                    {{ \App\Models\Listing::TYPES[$listing->transaction_type] }}
                </span>
                @if ($isDemo)
                    <span class="rounded-full bg-market-gold px-3 py-1 text-xs font-bold text-market-ink">Annonce de démonstration</span>
                @endif
                @if ($listing->owner_id === null && $listing->collectionRecord)
                    <span class="rounded-full bg-market-sand px-3 py-1 text-xs font-bold text-market-green">Annonce collectée</span>
                @endif
            </div>
            <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
                <h1 class="max-w-4xl break-words text-3xl leading-[1.08] font-bold tracking-tight sm:text-5xl">{{ $displayTitle }}</h1>
                <button type="button" x-data="{ copied: false, legacyCopy(url) { const field = document.createElement('textarea'); field.value = url; field.style.position = 'fixed'; field.style.opacity = '0'; document.body.appendChild(field); field.select(); try { document.execCommand('copy'); } catch (error) {} field.remove(); }, share() { const url = window.location.href; const done = () => { this.copied = true; setTimeout(() => this.copied = false, 1800); }; if (navigator.clipboard?.writeText) { navigator.clipboard.writeText(url).then(done, () => { this.legacyCopy(url); done(); }); } else { this.legacyCopy(url); done(); } } }"
                    @click="share()"
                    class="market-chip shrink-0">
                    <x-icon name="external" class="size-4" />
                    <span x-show="! copied">Partager</span>
                    <span x-show="copied" x-cloak class="text-market-green" role="status">Lien copié</span>
                </button>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-market-muted">
                <span class="inline-flex items-center gap-1.5 font-semibold text-market-ink"><x-icon name="map-pin" class="size-4 text-market-green" /> {{ $listing->location->displayName() }}</span>
                <span class="inline-flex items-center gap-1.5"><x-icon name="grid" class="size-4" /> {{ $listing->category->name }}</span>
                <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-4" /> Publiée le {{ $listing->published_at->timezone(config('marketplace.timezone'))->format('d/m/Y') }}</span>
                <span class="hidden sm:inline">Réf. {{ $listing->reference }}</span>
            </div>
        </header>

        <div x-data="{ lightbox: false, photo: 0, total: {{ $listing->images->count() }} }" x-effect="document.body.style.overflow = lightbox ? 'hidden' : ''" @keydown.escape.window="lightbox = false">
            @if ($cover)
                <div @class(['grid gap-2', 'sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' => $listing->images->count() > 1])>
                    <button type="button" @click="photo = 0; lightbox = true" @class(['relative overflow-hidden rounded-3xl bg-stone-200 focus-visible:outline-offset-[-4px]', 'aspect-[4/3] sm:aspect-[16/9]' => $listing->images->count() === 1, 'aspect-[4/3] sm:aspect-[16/11]' => $listing->images->count() > 1])" aria-label="Ouvrir la galerie photo">
                        <img class="h-full w-full object-cover" width="1200" height="900" fetchpriority="high"
                            src="{{ route('catalog.photo', [$listing->reference, $cover->reference, 'display']) }}" alt="Photo 1 de l’annonce : {{ $displayTitle }}">
                        @if ($listing->images->count() > 1)
                            <span class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-black/60 px-3 py-1.5 text-xs font-bold text-white backdrop-blur">
                                <x-icon name="photo" class="size-4" /> Voir les {{ $listing->images->count() }} photos
                            </span>
                        @endif
                    </button>
                    @if ($listing->images->count() > 1)
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-2">
                            @foreach ($listing->images->skip(1)->take(4) as $image)
                                <button type="button" @click="photo = {{ $loop->index + 1 }}; lightbox = true" class="relative aspect-square overflow-hidden rounded-2xl bg-stone-200 focus-visible:outline-offset-[-4px]" aria-label="Ouvrir la photo {{ $loop->iteration + 1 }}">
                                    <img class="h-full w-full object-cover transition hover:scale-105" width="320" height="320" loading="lazy" decoding="async"
                                        src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'thumb']) }}" alt="">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="grid aspect-[16/9] place-items-center rounded-3xl border border-market-line bg-market-sand text-market-muted sm:aspect-[16/7]">
                    <div class="text-center">
                        <x-icon name="photo" class="mx-auto size-10" />
                        <p class="mt-2 text-sm font-semibold">Photos à venir</p>
                    </div>
                </div>
            @endif

            <div x-show="lightbox" x-cloak role="dialog" aria-modal="true" aria-label="Galerie photo de l’annonce" class="fixed inset-0 z-50 flex flex-col bg-black/95 text-white">
                <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <p class="text-sm font-semibold" x-text="(photo + 1) + ' / ' + total"></p>
                    <button type="button" @click="lightbox = false" class="grid size-10 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Fermer la galerie">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-3 pb-5 sm:px-10">
                    @foreach ($listing->images as $image)
                        <img x-show="photo === {{ $loop->index }}" x-cloak src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'display']) }}"
                            alt="Photo {{ $loop->iteration }} de {{ $displayTitle }}" class="max-h-full max-w-full rounded-xl object-contain">
                    @endforeach
                    @if ($listing->images->count() > 1)
                        <button type="button" @click="photo = (photo - 1 + total) % total" class="absolute left-2 grid size-11 place-items-center rounded-full bg-white/15 backdrop-blur hover:bg-white/25 sm:left-5" aria-label="Photo précédente">
                            <x-icon name="chevron-left" class="size-6" />
                        </button>
                        <button type="button" @click="photo = (photo + 1) % total" class="absolute right-2 grid size-11 place-items-center rounded-full bg-white/15 backdrop-blur hover:bg-white/25 sm:right-5" aria-label="Photo suivante">
                            <x-icon name="chevron-right" class="size-6" />
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,22rem)] lg:gap-8">
            <div class="min-w-0 space-y-6">
                <section class="market-card p-5 sm:p-6" aria-label="Informations clés">
                    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div>
                            <dt class="market-label">Type</dt>
                            <dd class="mt-1 text-sm font-bold">{{ \App\Models\Listing::TYPES[$listing->transaction_type] }}</dd>
                        </div>
                        <div>
                            <dt class="market-label">Catégorie</dt>
                            <dd class="mt-1 text-sm font-bold">{{ $listing->category->name }}</dd>
                        </div>
                        <div>
                            <dt class="market-label">Localisation</dt>
                            <dd class="mt-1 text-sm font-bold">{{ $listing->location->name }}</dd>
                        </div>
                        <div>
                            <dt class="market-label">Statut</dt>
                            <dd class="mt-1 inline-flex items-center gap-1.5 text-sm font-bold text-market-green"><span class="size-2 rounded-full bg-emerald-500"></span> Disponible</dd>
                        </div>
                    </dl>
                </section>

                @if (! $hasRentalDetails && $characteristics->isNotEmpty())
                    <section id="listing-characteristics" class="scroll-mt-24 rounded-3xl border border-market-line bg-white p-5 shadow-sm sm:p-7" aria-labelledby="listing-characteristics-title">
                        <h2 id="listing-characteristics-title" class="text-xl font-bold sm:text-2xl">Caractéristiques</h2>
                        <dl class="mt-4 grid grid-cols-1 gap-px overflow-hidden rounded-2xl bg-market-line sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($characteristics as $definition)
                                @php($value = $attributeValues->get($definition->id))
                                <div class="min-w-0 bg-white p-4">
                                    <dt class="flex items-center gap-2 break-words text-xs font-semibold tracking-wide text-market-muted uppercase">
                                        <x-icon name="check" class="size-3.5 shrink-0 text-market-green" /> {{ $definition->label }}
                                    </dt>
                                    <dd @class(['mt-1 break-words', 'font-bold' => $value !== null, 'text-sm text-stone-600' => $value === null])>
                                        {{ $value ?? 'Non renseigné' }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($hasRentalDetails)
                    <div class="scroll-mt-24">
                        @include('catalog.house-rental-details')
                    </div>
                @endif

                @unless ($hasRentalDetails)
                    <section class="rounded-3xl border border-market-line bg-white p-5 shadow-sm sm:p-7" aria-labelledby="listing-description">
                        <h2 id="listing-description" class="text-xl font-bold sm:text-2xl">Description</h2>
                        <p class="mt-3 max-w-3xl whitespace-pre-wrap break-words leading-7 text-stone-800">{{ $listing->description }}</p>
                    </section>
                @endunless

                <section class="rounded-3xl border border-market-line bg-white p-5 shadow-sm sm:p-7" aria-labelledby="listing-seller">
                    <h2 id="listing-seller" class="sr-only">Annonceur</h2>
                    <div class="flex items-start gap-4">
                        <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-2xl bg-market-sand text-lg font-bold text-market-green">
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
                            <ul class="mt-3 grid gap-1.5 text-xs text-market-muted sm:grid-cols-2">
                                <li class="flex items-center gap-1.5"><x-icon name="shield-check" class="size-3.5 text-market-green" /> Coordonnées protégées</li>
                                <li class="flex items-center gap-1.5"><x-icon name="chat" class="size-3.5 text-market-green" /> Échange via la plateforme</li>
                            </ul>
                        </div>
                    </div>
                </section>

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
            </div>

            <aside class="min-w-0">
                <section id="contact" class="scroll-mt-24 rounded-3xl border border-market-line bg-white p-5 shadow-[0_1px_2px_#1728240d,0_16px_40px_-20px_#17282426] sm:p-6 lg:sticky lg:top-20" aria-labelledby="listing-price">
                    <h2 id="listing-price" class="sr-only">Prix et contact</h2>
                    <p class="break-words text-3xl font-extrabold tracking-tight text-market-ink">{{ $listing->priceLabel() }}@if ($houseRental && $listing->price !== null)<span class="text-base font-semibold text-market-muted"> / mois</span>@endif</p>
                    @if ($listing->negotiable)<p class="mt-1 inline-flex rounded-full bg-market-sand px-2.5 py-1 text-xs font-semibold text-market-green">Prix négociable</p>@endif

                    <dl class="mt-4 grid gap-2.5 border-t border-market-line pt-4 text-sm">
                        <div class="flex items-start justify-between gap-3"><dt class="text-market-muted">Localisation</dt><dd class="text-right font-semibold">{{ $listing->location->displayName() }}</dd></div>
                        <div class="flex items-start justify-between gap-3"><dt class="text-market-muted">Catégorie</dt><dd class="text-right font-semibold">{{ $listing->category->name }}</dd></div>
                    </dl>

                    @if ($hasRentalDetails)
                        <a href="#house-rental-details" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-market-green underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green">Voir les détails de la location <x-icon name="arrow-right" class="size-4" /></a>
                    @elseif ($characteristics->isNotEmpty())
                        <a href="#listing-characteristics" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-market-green underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green">Voir les caractéristiques <x-icon name="arrow-right" class="size-4" /></a>
                    @endif

                    @error('body')<p role="alert" class="mt-4 text-sm text-red-800">{{ $message }}</p>@enderror

                    @if ($demoContacts)
                        <section aria-label="Coordonnées fictives" class="mt-4 rounded-2xl border border-market-line bg-market-paper p-3 text-sm">
                            <h3 class="text-xs font-bold tracking-wide text-market-muted uppercase">Coordonnées fictives</h3>
                            <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-2">
                                @foreach ($demoContacts as $label => $number)
                                    <div><dt class="text-xs text-market-muted">{{ $label }}</dt><dd class="font-semibold">{{ $number }}</dd></div>
                                @endforeach
                            </dl>
                        </section>
                    @endif

                    @if ($hasContact || auth()->check())
                        <div class="mt-5 grid gap-2.5 border-t border-market-line pt-5 [&_button]:w-full [&_a]:w-full">
                            @if ($rentalPhones)
                                <ul aria-label="Téléphones" class="grid gap-2 text-sm">
                                    @foreach ($rentalPhones as $phone)
                                        <li><a class="inline-flex items-center gap-2 font-semibold text-market-green hover:underline" href="tel:{{ $phone }}"><x-icon name="phone" class="size-4" /> {{ $phone }}</a></li>
                                    @endforeach
                                </ul>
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
                </section>
            </aside>
        </div>

        @if ($similar->isNotEmpty())
            <section aria-labelledby="similar-listings" class="border-t border-market-line pt-7">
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
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-market-line bg-white/95 px-4 py-3 shadow-[0_-8px_30px_-18px_#17282440] backdrop-blur lg:hidden">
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
