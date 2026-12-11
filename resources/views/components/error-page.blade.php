@props(['title', 'description', 'icon' => 'search'])

<x-layout :title="$title">
    <section class="mx-auto max-w-xl">
        <div class="market-card overflow-hidden text-center">
            <div class="bg-market-paper px-6 py-9">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-market-green text-market-gold">
                    <x-icon :name="$icon" class="size-6" />
                </span>
                <h1 class="mt-4 text-2xl font-bold tracking-tight text-market-ink sm:text-3xl">{{ $title }}</h1>
            </div>
            <div class="p-6 sm:p-8">
                <p class="leading-7 text-stone-700">{{ $description }}</p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a class="market-action" href="{{ route('home') }}">Retour à l’accueil</a>
                    <a class="market-chip" href="{{ route('catalog.index') }}">Voir les annonces</a>
                </div>
            </div>
        </div>
    </section>
</x-layout>
