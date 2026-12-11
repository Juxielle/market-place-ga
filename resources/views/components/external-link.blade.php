@props(['title', 'destination', 'back'])

<x-layout :title="$title">
    <section class="mx-auto max-w-lg">
        <div class="market-card overflow-hidden">
            <div class="bg-market-green px-6 py-7 text-white sm:px-8">
                <span class="grid size-11 place-items-center rounded-2xl bg-market-gold text-market-ink">
                    <x-icon name="external" class="size-5" />
                </span>
                <p class="mt-4 text-xs font-bold tracking-[0.14em] text-market-gold uppercase">Lien externe</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">{{ $title }}</h1>
            </div>
            <div class="p-6 sm:p-8">
                <p class="text-sm text-market-muted">Vous allez quitter la marketplace pour rejoindre :</p>
                <p class="mt-1 break-all font-semibold text-market-ink">{{ parse_url($destination, PHP_URL_HOST) }}</p>
                <p class="mt-4 rounded-xl border border-market-line bg-market-paper/60 px-4 py-3 text-sm leading-6 text-stone-700">
                    La marketplace n’est pas responsable du contenu, des offres ou des pratiques du site de destination.
                </p>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a class="market-action" href="{{ $destination }}" rel="noreferrer">Continuer vers le site</a>
                    <a class="market-chip" href="{{ $back }}">Revenir à la marketplace</a>
                </div>
            </div>
        </div>
    </section>
</x-layout>
