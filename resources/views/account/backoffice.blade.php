<x-layout title="Administration">
    <section class="rounded-xl border border-stone-200 bg-white p-6">
        <h1 class="text-3xl font-semibold">Administration</h1>
        @can('review-collection')
            <a class="mt-4 inline-block underline" href="{{ route('administration.overview') }}">Tableau de bord et gestion</a>
            <a class="mt-4 inline-block underline" href="{{ route('references.index', 'categories') }}">Référentiels</a>
            <a class="mt-4 inline-block underline" href="{{ route('monetization.index') }}">Monétisation</a>
        @endcan
        @can('access-collection')
            <a class="mt-4 inline-block underline" href="{{ route('collection.index') }}">Collecte d’annonces</a>
        @endcan
        @can('moderate-reports')
            <a class="mt-4 inline-block underline" href="{{ route('moderation.reports') }}">Signalements de messages</a>
            <a class="mt-4 inline-block underline" href="{{ route('content-moderation.index') }}">Signalements d’annonces et de comptes</a>
            <a class="mt-4 inline-block underline" href="{{ route('professionals.review') }}">Vérification des professionnels</a>
        @endcan
        <p class="mt-4">Connecté en tant que {{ auth()->user()->name }}.</p>
        <a class="mt-6 inline-block underline" href="{{ route('dashboard') }}">Retour à mon compte</a>
    </section>
</x-layout>
