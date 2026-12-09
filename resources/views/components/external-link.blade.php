@props(['title', 'destination', 'back'])

<x-layout :title="$title">
    <section class="mx-auto max-w-lg rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-9">
        <h1 class="text-3xl font-bold tracking-tight">{{ $title }}</h1>
        <p class="mt-3 text-stone-700">Destination : {{ parse_url($destination, PHP_URL_HOST) }}</p>
        <div class="mt-6 flex flex-wrap items-center gap-4">
            <a class="market-action" href="{{ $destination }}" rel="noreferrer">Continuer</a>
            <a class="font-semibold text-market-green underline" href="{{ $back }}">Revenir à la marketplace</a>
        </div>
    </section>
</x-layout>
