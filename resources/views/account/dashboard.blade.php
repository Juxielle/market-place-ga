<x-layout title="Mon compte">
    <h1 class="text-3xl font-semibold">Mon compte</h1>
    <p class="mt-4">{{ auth()->user()->name }}</p>
    <p>{{ auth()->user()->email }}</p>
    @if (config('session.driver') === 'database')
        <livewire:account-sessions />
    @endif
    <a class="mt-6 mr-4 inline-block font-semibold underline" href="{{ route('owner.listings.index') }}">Mes annonces</a>
    <a class="mt-6 mr-4 inline-block font-semibold underline" href="{{ route('professionals.edit') }}">Ma vitrine professionnelle</a>
    <a class="mt-6 mr-4 inline-block font-semibold underline" href="{{ route('appeals.index') }}">Décisions et recours</a>
    <a class="mt-6 mr-4 inline-block font-semibold underline" href="{{ route('payments.index') }}">Promotions et abonnements</a>
    <a class="mt-6 mr-4 inline-block font-semibold underline" href="{{ route('favorites.index') }}">Mes favoris</a>
    <a class="mt-6 mr-4 inline-block font-semibold underline" href="{{ route('messages.index') }}">Messagerie</a>
    @can('access-backoffice')
        <a class="mt-6 inline-block font-semibold underline" href="{{ route('backoffice') }}">Accéder à l’administration</a>
    @endcan
</x-layout>
