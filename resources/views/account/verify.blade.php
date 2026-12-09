<x-layout title="Vérifier votre adresse">
    <section class="mx-auto max-w-lg rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-9">
        <h1 class="text-3xl font-bold tracking-tight">Vérifier votre adresse e-mail</h1>
        <p class="mt-4 leading-7 text-stone-700">Ouvrez le lien envoyé à <strong class="break-all">{{ auth()->user()->email }}</strong> pour accéder à votre compte.</p>
        <p class="mt-3 text-sm leading-6 text-stone-600">Si le message tarde à arriver, vérifiez vos courriers indésirables ou demandez un nouveau lien.</p>
        <form action="{{ route('verification.send') }}" method="post" class="mt-6">
            @csrf
            <x-button>Renvoyer le lien</x-button>
        </form>
    </section>
</x-layout>
