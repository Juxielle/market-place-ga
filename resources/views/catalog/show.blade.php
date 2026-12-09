@php
    $isDemo = str_starts_with($listing->title, '[Démo] ');
    $displayTitle = $isDemo ? substr($listing->title, strlen('[Démo] ')) : $listing->title;
    $canonical = route('catalog.show', $listing->reference);
    $description = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($listing->description), 155);
    $cover = $listing->images->first();
    $attributeValues = $listing->values->pluck('value', 'category_attribute_id');
    $characteristics = $listing->category->definitions->sortBy(fn ($definition) => $attributeValues->has($definition->id) ? 0 : 1);
    $socialImage = $cover ? route('catalog.photo', [$listing->reference, $cover->reference, 'display']) : null;
    $structuredData = $isDemo ? null : array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $displayTitle,
        'description' => $description,
        'url' => $canonical,
        'image' => $socialImage,
    ]);
@endphp
<x-layout :title="$displayTitle" :canonical="$canonical" :description="$description"
    :social-image="$socialImage" :structured-data="$structuredData" :noindex="$isDemo">
    <nav aria-label="Fil d’Ariane" class="mb-5 flex flex-wrap gap-2 text-sm text-stone-600">
        <a class="underline" href="{{ route('catalog.index') }}">Annonces</a>
        <span aria-hidden="true">/</span>
        <a class="underline" href="{{ route('catalog.category', $listing->category->parent->slug) }}">{{ $listing->category->parent->name }}</a>
        <span aria-hidden="true">/</span>
        <a class="underline" href="{{ route('catalog.category', $listing->category->slug) }}">{{ $listing->category->name }}</a>
    </nav>
    <article class="space-y-5 sm:space-y-7">
        <header class="border-b border-stone-200 pb-5 sm:pb-7">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-market-green">{{ \App\Models\Listing::TYPES[$listing->transaction_type] }}</span>
                @if ($isDemo)
                    <span class="rounded-full bg-market-gold px-3 py-1 text-xs font-bold text-market-ink">Annonce de démonstration</span>
                @endif
            </div>
            <h1 class="mt-3 max-w-4xl break-words text-3xl leading-tight font-bold tracking-tight sm:text-5xl">{{ $displayTitle }}</h1>
        </header>

        <div @class(['grid items-start gap-5 sm:gap-7', 'lg:grid-cols-[minmax(0,1fr)_minmax(18rem,22rem)]' => $cover])>
            @if ($cover)
                <div class="min-w-0">
                    <a href="{{ route('catalog.photo', [$listing->reference, $cover->reference, 'display']) }}" aria-label="Voir la photo 1 en grand"
                        class="block overflow-hidden rounded-3xl bg-stone-200 focus-visible:outline-offset-[-4px]">
                        <img class="aspect-[4/3] w-full object-cover sm:aspect-[16/10]" width="1200" height="900" fetchpriority="high"
                            src="{{ route('catalog.photo', [$listing->reference, $cover->reference, 'display']) }}" alt="Photo 1 de l’annonce">
                    </a>
                    @if ($listing->images->count() > 1)
                        <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5 sm:gap-3">
                            @foreach ($listing->images->skip(1) as $image)
                                <a href="{{ route('catalog.photo', [$listing->reference, $image->reference, 'display']) }}" aria-label="Voir la photo {{ $loop->iteration + 1 }} en grand" class="block overflow-hidden rounded-xl bg-stone-200 focus-visible:outline-offset-[-4px]">
                                    <img class="aspect-[4/3] w-full object-cover" width="320" height="240" loading="lazy" decoding="async"
                                        src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'thumb']) }}" alt="">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <section aria-labelledby="listing-price" class="min-w-0 overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
                <div class="bg-market-green p-5 text-white sm:p-6">
                    <h2 id="listing-price" class="sr-only">Prix</h2>
                    <p class="break-words text-3xl font-bold tracking-tight text-market-gold">{{ $listing->priceLabel() }}</p>
                    @if ($listing->negotiable)<p class="mt-1 text-sm text-white/80">Prix négociable</p>@endif
                </div>
                <div class="p-5 sm:p-6">
                    <dl class="grid gap-3 text-sm">
                        <div class="flex flex-wrap justify-between gap-x-3 gap-y-1"><dt class="text-stone-600">Localisation</dt><dd class="font-semibold">{{ $listing->location->displayName() }}</dd></div>
                        <div class="flex flex-wrap justify-between gap-x-3 gap-y-1"><dt class="text-stone-600">Catégorie</dt><dd class="font-semibold">{{ $listing->category->name }}</dd></div>
                    </dl>
                    @if ($characteristics->isNotEmpty())
                        <a href="#listing-characteristics" class="mt-4 inline-block text-sm font-semibold text-market-green underline underline-offset-4">Voir les caractéristiques</a>
                    @endif
                    @error('body')<p role="alert" class="mt-4 text-sm text-red-800">{{ $message }}</p>@enderror
                    @if ($whatsapp || $listing->owner_id || auth()->check())
                        <div class="mt-5 grid gap-2.5 border-t border-stone-200 pt-5 [&_button]:w-full">
                            @if ($whatsapp)
                                <form method="post" action="{{ route('catalog.whatsapp', $listing->reference) }}">
                                    @csrf
                                    <x-button type="submit">Contacter sur WhatsApp</x-button>
                                </form>
                            @endif
                            @auth
                                @if ($listing->owner_id && auth()->id() !== $listing->owner_id)
                                    <form method="post" action="{{ route('messages.start', $listing->reference) }}">
                                        @csrf
                                        <x-button type="submit">Envoyer un message</x-button>
                                    </form>
                                @endif
                                @if ($claimable && auth()->user()->hasVerifiedEmail())
                                    <form method="post" action="{{ route('collection.claim', $listing->reference) }}">
                                        @csrf
                                        <button class="rounded-lg border border-stone-400 px-4 py-3 font-semibold">Revendiquer cette annonce</button>
                                    </form>
                                @endif
                                <form method="post" action="{{ route($favorite ? 'favorites.destroy' : 'favorites.store', $listing->reference) }}">
                                    @csrf
                                    @method($favorite ? 'DELETE' : 'PUT')
                                    <button class="rounded-lg border border-stone-400 px-4 py-3 font-semibold">{{ $favorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}</button>
                                </form>
                            @else
                                @if ($listing->owner_id)
                                    <a class="rounded-lg border border-stone-400 px-4 py-3 font-semibold" href="{{ route('login') }}">Se connecter pour envoyer un message</a>
                                @endif
                            @endauth
                        </div>
                    @endif
                </div>
            </section>
        </div>
        @if ($characteristics->isNotEmpty())
            <section class="scroll-mt-5 rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="listing-characteristics">
                <h2 id="listing-characteristics" class="text-xl font-semibold">Caractéristiques</h2>
                <dl class="mt-4 grid grid-cols-1 divide-y divide-stone-200 overflow-hidden rounded-2xl border border-stone-200 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-3">
                    @foreach ($characteristics as $definition)
                        @php($value = $attributeValues->get($definition->id))
                        <div class="min-w-0 p-4 odd:bg-market-paper sm:border-b sm:border-stone-200">
                            <dt class="break-words text-sm text-stone-700">{{ $definition->label }}</dt>
                            <dd @class(['mt-1 break-words', 'font-semibold' => $value !== null, 'text-sm text-stone-600' => $value === null])>
                                {{ $value ?? 'Non renseigné' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif
        <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="listing-description">
            <h2 id="listing-description" class="text-xl font-semibold">Description</h2>
            <p class="mt-3 max-w-3xl whitespace-pre-wrap break-words leading-7 text-stone-800">{{ $listing->description }}</p>
        </section>
        @if (auth()->user()?->hasVerifiedEmail() && auth()->id() !== $listing->owner_id)
            <details class="mt-6">
                <summary class="cursor-pointer underline">Signaler</summary>
                @include('moderation.errors')
                <form method="post" action="{{ route('content.report', $listing->reference) }}" class="mt-3 grid max-w-lg gap-3">
                    @csrf
                    <label>Objet du signalement <select name="target"><option value="listing">Annonce</option>@if ($listing->owner_id)<option value="user">Compte du vendeur</option>@endif</select></label>
                    <x-field name="reason" label="Motif" required minlength="5" maxlength="500" />
                    <x-button type="submit">Envoyer le signalement</x-button>
                </form>
            </details>
        @endif
        <p class="mt-8 break-all text-sm text-stone-600">Publiée le {{ $listing->published_at->timezone(config('marketplace.timezone'))->format('d/m/Y') }} · Réf. {{ $listing->reference }}</p>
    </article>
</x-layout>
