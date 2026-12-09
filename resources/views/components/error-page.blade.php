@props(['title', 'description'])

<x-layout :title="$title">
    <section class="mx-auto mt-8 max-w-xl rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-10">
        <h1 class="text-3xl font-bold tracking-tight">{{ $title }}</h1>
        <p class="mt-4 leading-7 text-stone-600">{{ $description }}</p>
        <div class="mt-6 flex flex-wrap items-center gap-4">
            <a class="market-action" href="{{ route('home') }}">Retour à l’accueil</a>
            <a class="font-semibold text-market-green underline" href="{{ route('catalog.index') }}">Voir les annonces</a>
        </div>
    </section>
</x-layout>
