@php
    [$title, $action] = match ($mode) {
        'register' => ['Créer un compte', 'register'],
        'forgot' => ['Mot de passe oublié', 'password.email'],
        'reset' => ['Définir un nouveau mot de passe', 'password.update'],
        default => ['Se connecter', 'login'],
    };
@endphp
<x-layout :title="$title">
    <section class="mx-auto max-w-md rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="mb-6 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
        <form method="post" action="{{ route($action) }}" class="grid gap-4">
            @csrf
            @if ($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
            @if ($mode === 'register')<x-field name="name" label="Nom" autocomplete="name" required maxlength="100" />@endif
            <x-field name="email" label="Adresse e-mail" type="email" autocomplete="email" :value="$mode === 'reset' && is_string(request('email')) ? request('email') : ''" required maxlength="254" />
            @if ($mode !== 'forgot')
                <x-field name="password" label="Mot de passe" type="password" :autocomplete="$mode === 'login' ? 'current-password' : 'new-password'" required />
            @endif
            @if (in_array($mode, ['register', 'reset'], true))
                <p class="text-sm text-stone-600">Utilisez au moins 12 caractères.</p>
                <x-field name="password_confirmation" label="Confirmer le mot de passe" type="password" autocomplete="new-password" required />
            @endif
            <x-button class="w-full">{{ $mode === 'forgot' ? 'Envoyer le lien' : $title }}</x-button>
        </form>
        @if ($mode === 'login')
            <div class="mt-6 flex flex-wrap gap-4 text-sm underline">
                <a href="{{ route('password.request') }}">Mot de passe oublié</a>
                <a href="{{ route('register') }}">Créer un compte</a>
            </div>
        @else
            <p class="mt-6 border-t border-stone-200 pt-4 text-sm">
                <a class="font-semibold text-market-green underline" href="{{ route('login') }}">Revenir à la connexion</a>
            </p>
        @endif
    </section>
</x-layout>
