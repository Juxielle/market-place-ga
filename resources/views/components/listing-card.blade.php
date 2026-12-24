@props(['listing', 'favorite' => null])
@php
    $demoPrefix = '[Démo] ';
    $isDemo = str_starts_with($listing->title, $demoPrefix);
    $displayTitle = $isDemo ? substr($listing->title, strlen($demoPrefix)) : $listing->title;
    $images = $listing->relationLoaded('images') && $listing->images->isNotEmpty()
        ? $listing->images->take(6)
        : collect(array_filter([$listing->cover]));
    $isFavorite = $favorite ?? (bool) ($listing->is_favorite ?? false);
    $isRental = $listing->isHouseRental();
    $facts = [];
    if ($listing->relationLoaded('values')) {
        $values = $listing->visibleValues();
        foreach (['surface', 'chambres', 'meuble', 'annee', 'kilometrage', 'transmission', 'carburant', 'etat', 'type_produit', 'stockage', 'marque', 'modele', 'puissance', 'deplacement', 'devis', 'materiel_fourni'] as $code) {
            $value = $values->get($code);
            if (blank($value)) {
                continue;
            }
            $fact = match ($code) {
                'puissance' => $value.' W',
                'surface' => $value.' m²',
                'chambres' => $value.((int) $value > 1 ? ' chambres' : ' chambre'),
                'kilometrage' => is_numeric($value) ? number_format($value, 0, ',', ' ').' km' : $value,
                'deplacement' => $value === 'Oui' ? 'Déplacement possible' : null,
                'devis' => $value === 'Oui' ? 'Devis possible' : null,
                'materiel_fourni' => $value === 'Oui' ? 'Matériel fourni' : null,
                default => $value,
            };
            if ($fact !== null) {
                $facts[] = $fact;
            }
            if (count($facts) === 3) {
                break;
            }
        }
    }
    $verifiedPro = $listing->owner?->professionalProfile?->verified_at;
@endphp
<article class="group flex h-full min-w-0 flex-col">
    <div x-data="{ active: 0, total: {{ max($images->count(), 1) }} }" class="relative">
        <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-market-sand">
            @forelse ($images as $image)
                <a href="{{ route('catalog.show', $listing->reference) }}" class="absolute inset-0 block focus-visible:outline-offset-[-4px]">
                    <img class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.04]"
                        @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async"
                        src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'thumb']) }}"
                        alt="{{ $loop->first ? 'Photo principale de '.$displayTitle : 'Photo '.$loop->iteration.' de '.$displayTitle }}"
                        x-show="active === {{ $loop->index }}" @if (! $loop->first) style="display:none" @endif>
                </a>
            @empty
                <a href="{{ route('catalog.show', $listing->reference) }}" class="flex h-full w-full flex-col items-center justify-center gap-2 text-market-muted">
                    <x-icon name="photo" class="size-8" />
                    <span class="text-xs font-semibold">Photo à venir</span>
                </a>
            @endforelse

            <div class="pointer-events-none absolute inset-x-0 top-0 flex items-start justify-between gap-2 bg-gradient-to-b from-black/25 to-transparent p-3">
                <div class="flex flex-wrap gap-1.5">
                    @if ($isDemo)
                        <span class="rounded-full bg-white/95 px-2.5 py-1 text-[0.65rem] font-extrabold tracking-wide text-market-green shadow-sm">EXEMPLE</span>
                    @endif
                    @if ($verifiedPro)
                        <span class="inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[0.65rem] font-extrabold tracking-wide text-market-green shadow-sm"><x-icon name="badge-check" class="size-3" /> PRO</span>
                    @endif
                </div>

                @auth
                    @cannot('access-backoffice')
                        <form method="post" action="{{ route($isFavorite ? 'favorites.destroy' : 'favorites.store', $listing->reference) }}" class="pointer-events-auto">
                            @csrf
                            @method($isFavorite ? 'DELETE' : 'PUT')
                            <button type="submit" class="grid size-9 place-items-center rounded-full bg-white/90 text-market-ink shadow-sm backdrop-blur transition hover:scale-105 hover:bg-white" aria-label="{{ $isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}" title="{{ $isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}">
                                <x-icon :name="$isFavorite ? 'heart-filled' : 'heart'" class="size-5 {{ $isFavorite ? 'text-rose-600' : '' }}" />
                            </button>
                        </form>
                    @endcannot
                @else
                    <a href="{{ route('login') }}" class="pointer-events-auto grid size-9 place-items-center rounded-full bg-white/90 text-market-ink shadow-sm backdrop-blur transition hover:scale-105 hover:bg-white" aria-label="Se connecter pour ajouter aux favoris" title="Se connecter pour ajouter aux favoris">
                        <x-icon name="heart" class="size-5" />
                    </a>
                @endauth
            </div>

            @if ($images->count() > 1)
                <button type="button" @click.prevent="active = (active - 1 + total) % total"
                    class="absolute left-2 top-1/2 z-10 grid size-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-market-ink opacity-100 pointer-fine:opacity-0 shadow-sm backdrop-blur transition hover:scale-105 group-hover:opacity-100 focus:opacity-100"
                    aria-label="Photo précédente">
                    <x-icon name="chevron-left" class="size-4" />
                </button>
                <button type="button" @click.prevent="active = (active + 1) % total"
                    class="absolute right-2 top-1/2 z-10 grid size-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-market-ink opacity-100 pointer-fine:opacity-0 shadow-sm backdrop-blur transition hover:scale-105 group-hover:opacity-100 focus:opacity-100"
                    aria-label="Photo suivante">
                    <x-icon name="chevron-right" class="size-4" />
                </button>
                <div class="absolute inset-x-0 bottom-2.5 flex justify-center gap-1.5">
                    @foreach ($images as $image)
                        <button type="button" @click.prevent="active = {{ $loop->index }}" aria-label="Voir la photo {{ $loop->iteration }}"
                            class="size-1.5 rounded-full transition" :class="active === {{ $loop->index }} ? 'w-4 bg-white' : 'bg-white/70 hover:bg-white'"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col pt-3">
        <p class="flex flex-wrap items-center gap-x-1.5 break-words text-[0.7rem] font-bold tracking-wide text-market-green uppercase">
            <span class="min-w-0">{{ $listing->category->name }}</span>
            <span aria-hidden="true" class="text-market-muted">·</span>
            <span class="text-market-muted">{{ \App\Models\Listing::TYPES[$listing->transaction_type] }}</span>
        </p>
        <h2 class="mt-1 line-clamp-2 text-[0.95rem] leading-snug font-bold tracking-tight sm:text-base">
            <a href="{{ route('catalog.show', $listing->reference) }}" class="hover:underline decoration-market-green/40 underline-offset-2">{{ $displayTitle }}</a>
        </h2>
        <p class="mt-1 flex items-center gap-1.5 truncate text-xs text-market-muted sm:text-sm">
            <x-icon name="map-pin" class="size-3.5 shrink-0" />
            {{ $listing->location->displayName() }}
        </p>
        @if ($facts)
            <p class="mt-1.5 text-xs leading-5 break-words text-market-muted">{{ implode(' · ', $facts) }}</p>
        @endif
        <div class="mt-auto flex flex-wrap items-end justify-between gap-1 pt-2.5">
            <p class="text-base font-extrabold text-market-green sm:text-lg">
                {{ $listing->priceLabel() }}@if ($isRental && $listing->price !== null)<span class="text-xs font-semibold text-market-muted"> / mois</span>@endif
            </p>
            @if ($listing->owner_id === null && $listing->collectionRecord)
                <span class="inline-flex items-center gap-1 text-[0.65rem] font-bold text-market-muted"><x-icon name="shield-check" class="size-3" /> Collectée</span>
            @endif
        </div>
    </div>
</article>
