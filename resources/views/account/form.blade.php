@php
    [$title, $action] = match ($mode) {
        'register' => ['Créer un compte', 'register'],
        'forgot' => ['Mot de passe oublié', 'password.email'],
        'reset' => ['Définir un nouveau mot de passe', 'password.update'],
        default => ['Se connecter', 'login'],
    };
@endphp
<x-layout :title="$title">
    <section class="mx-auto {{ $mode === 'forgot' ? 'max-w-md' : 'max-w-2xl' }}">
        <div class="market-card overflow-hidden">
            <div class="bg-market-green px-6 py-4 text-white sm:px-8">
                <p class="text-xs font-bold tracking-[0.14em] text-market-gold uppercase">Marketplace</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight">{{ $title }}</h1>
                <p class="mt-2 text-sm text-white/75">Annonces locales, vérifiées et proches de chez vous.</p>
            </div>
            <div class="p-4 sm:px-8 sm:py-5">
                <form method="post" action="{{ route($action) }}" class="market-fields">
                    @csrf
                    @if ($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
                    @if ($mode === 'register')<x-field name="name" label="Nom" autocomplete="name" required maxlength="100" />@endif
                    <x-field :wide="$mode !== 'register'" name="email" label="Adresse e-mail" type="email" autocomplete="email" :value="$mode === 'reset' && is_string(request('email')) ? request('email') : ''" required maxlength="254" />
                    @if ($mode !== 'forgot')
                        <x-field :wide="$mode === 'login'" name="password" label="Mot de passe" type="password" :autocomplete="$mode === 'login' ? 'current-password' : 'new-password'" required />
                    @endif
                    @if (in_array($mode, ['register', 'reset'], true))
                        <x-field name="password_confirmation" label="Confirmer le mot de passe" type="password" autocomplete="new-password" required />
                        <p class="text-sm text-market-muted">Utilisez au moins 12 caractères.</p>
                    @endif
                    <x-button class="mt-1 w-full">{{ $mode === 'forgot' ? 'Envoyer le lien' : $title }}</x-button>
                </form>

                @if ($mode === 'login')
                    <div class="mt-4 flex flex-wrap gap-4 border-t border-market-line pt-3 text-sm">
                        <a class="market-link" href="{{ route('password.request') }}">Mot de passe oublié</a>
                        <a class="market-link" href="{{ route('register') }}">Créer un compte</a>
                    </div>
                @else
                    <p class="mt-4 border-t border-market-line pt-3 text-sm">
                        <a class="market-link" href="{{ route('login') }}">Revenir à la connexion</a>
                    </p>
                @endif
            </div>
        </div>
    </section>
</x-layout>
