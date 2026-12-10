<x-layout title="Vérifier votre adresse">
    <section class="mx-auto max-w-lg">
        <div class="market-card overflow-hidden">
            <div class="bg-market-green px-6 py-7 text-white sm:px-9">
                <span class="grid size-11 place-items-center rounded-2xl bg-market-gold text-market-ink"><x-icon name="mail" class="size-5" /></span>
                <h1 class="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">Vérifier votre adresse e-mail</h1>
            </div>
            <div class="p-6 sm:p-9">
                <p class="leading-7 text-stone-700">Ouvrez le lien envoyé à <strong class="break-all">{{ auth()->user()->email }}</strong> pour accéder à votre compte.</p>
                <p class="mt-3 text-sm leading-6 text-market-muted">Si le message tarde à arriver, vérifiez vos courriers indésirables ou demandez un nouveau lien.</p>
                <form action="{{ route('verification.send') }}" method="post" class="mt-6">
                    @csrf
                    <x-button>Renvoyer le lien</x-button>
                </form>
            </div>
        </div>
    </section>
</x-layout>
