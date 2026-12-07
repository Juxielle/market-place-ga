<x-layout :title="$listing->title">
    <nav aria-label="Fil d’Ariane" class="mb-5 flex flex-wrap gap-2 text-sm text-stone-600">
        <a class="underline" href="{{ route('catalog.index') }}">Annonces</a>
        <span aria-hidden="true">/</span>
        <a class="underline" href="{{ route('catalog.category', $listing->category->parent->slug) }}">{{ $listing->category->parent->name }}</a>
        <span aria-hidden="true">/</span>
        <a class="underline" href="{{ route('catalog.category', $listing->category->slug) }}">{{ $listing->category->name }}</a>
    </nav>
    <article class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-8">
        <header>
            <p class="text-sm font-medium text-stone-600">{{ \App\Models\Listing::TYPES[$listing->transaction_type] }} · {{ $listing->location->displayName() }}</p>
            @php($isDemo = str_starts_with($listing->title, '[Démo] '))
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">{{ $isDemo ? substr($listing->title, strlen('[Démo] ')) : $listing->title }}</h1>
            @if ($isDemo)<p class="mt-3 inline-flex rounded-md bg-market-gold px-2.5 py-1 text-xs font-bold text-market-ink">Annonce de démonstration</p>@endif
            <p class="mt-4 text-xl font-semibold text-emerald-900">{{ $listing->priceLabel() }} @if ($listing->negotiable)<span class="text-sm font-normal text-stone-600">· Négociable</span>@endif</p>
        </header>
        @error('body')<p role="alert" class="mt-5 text-sm text-red-800">{{ $message }}</p>@enderror
        <div class="mt-5 flex flex-wrap gap-3">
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
        @if ($listing->images->isNotEmpty())
            <div class="mt-7 grid max-w-4xl grid-cols-2 gap-3">
                @foreach ($listing->images as $image)
                    <a href="{{ route('catalog.photo', [$listing->reference, $image->reference, 'display']) }}" aria-label="Voir la photo {{ $loop->iteration }} en grand" @class(['col-span-2' => $loop->first])>
                        <img @class(['w-full rounded-xl bg-stone-100 object-cover', 'aspect-[3/2] sm:aspect-[16/9]' => $loop->first, 'aspect-[4/3]' => ! $loop->first]) loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async"
                            src="{{ route('catalog.photo', [$listing->reference, $image->reference, ($loop->first ? 'display' : 'thumb')]) }}" alt="Photo {{ $loop->iteration }} de l’annonce">
                    </a>
                @endforeach
            </div>
        @endif
        <h2 class="mt-8 text-xl font-semibold">Description</h2>
        <p class="mt-3 whitespace-pre-wrap break-words text-stone-800">{{ $listing->description }}</p>
        @if ($listing->values->isNotEmpty())
            <h2 class="mt-8 text-xl font-semibold">Caractéristiques</h2>
            <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($listing->values as $attribute)
                    <div class="rounded-lg bg-stone-100 p-3"><dt class="text-sm text-stone-600">{{ $attribute->definition->label }}</dt><dd class="mt-1 font-medium">{{ $attribute->value }}</dd></div>
                @endforeach
            </dl>
        @endif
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
