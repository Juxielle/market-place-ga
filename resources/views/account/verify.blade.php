<x-layout title="Vérifier votre adresse">
    <h1 class="text-3xl font-semibold">Vérifier votre adresse e-mail</h1>
    <p class="mt-4">Ouvrez le lien de vérification reçu par e-mail pour accéder à votre compte.</p>
    <form action="{{ route('verification.send') }}" method="post" class="mt-6">
        @csrf
        <x-button>Renvoyer le lien</x-button>
    </form>
</x-layout>
