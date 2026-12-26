<x-layout title="Promotions et abonnements">
    <x-page-header eyebrow="Espace personnel" title="Promotions et abonnements" :description="$available ? 'Paiements de démonstration en mode sandbox.' : 'Les achats seront disponibles après activation d’un fournisseur de paiement.'" />

    @include('moderation.errors')
    @if ($selected)
        <p class="mb-4 rounded-xl bg-market-sand p-4 text-sm">Annonce à booster · <strong>{{ $selected->title }}</strong></p>
    @endif

    <div class="grid gap-4">
        @foreach (['promotion' => ['Mettre une annonce en avant', 'Faites remonter une annonce dans les résultats et sur la page d’accueil.', 'megaphone'], 'subscription' => ['Abonnements professionnels', 'Développez votre vitrine avec un abonnement adapté à votre activité.', 'briefcase']] as $kind => [$label, $intro, $icon])
            <section>
                <div class="mb-3 flex items-center gap-2.5">
                    <span class="grid size-9 place-items-center rounded-xl bg-market-paper text-market-green"><x-icon :name="$icon" class="size-4" /></span>
                    <div>
                        <h2 class="text-lg font-bold tracking-tight">{{ $label }}</h2>
                        <p class="text-sm text-market-muted">{{ $intro }}</p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @forelse ($plans->get($kind, []) as $plan)
                        <article class="market-card flex h-full flex-col p-5 sm:p-6">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="font-bold">{{ $plan->name }}</h3>
                                <span class="rounded-full bg-market-gold/40 px-2.5 py-1 text-xs font-bold text-market-ink">{{ $plan->duration_days }} jours</span>
                            </div>
                            <p class="mt-3 text-2xl font-extrabold tracking-tight">{{ number_format($plan->price, 0, ',', ' ') }} <span class="text-sm font-semibold text-market-muted">{{ $plan->currency === 'XAF' ? 'FCFA' : $plan->currency }}</span></p>
                            @if ($plan->quota)<p class="mt-1 text-sm text-market-muted">Quota de l’offre · {{ $plan->quota }}</p>@endif
                            @if ($plan->benefits)<p class="mt-3 whitespace-pre-wrap text-sm leading-6 text-stone-700">{{ $plan->benefits }}</p>@endif
                            @if ($available && ($kind === 'promotion' ? $listings->isNotEmpty() : $professional))
                                <form method="post" action="{{ route('payments.checkout') }}" class="mt-auto grid gap-3 pt-4">
                                    @csrf
                                    <input type="hidden" name="plan" value="{{ $plan->id }}">
                                    <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                    @if ($kind === 'promotion')
                                        <label class="grid gap-1.5 text-sm font-semibold">Annonce à promouvoir
                                            <select name="listing" required class="market-input">
                                                @foreach ($listings as $listing)
                                                    <option value="{{ $listing->id }}" @selected($selected?->id === $listing->id)>{{ $listing->title }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    @endif
                                    <x-button type="submit" class="justify-self-start">Choisir {{ $plan->name }}</x-button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <x-empty-state class="sm:col-span-2" title="Aucune offre disponible" description="Les offres seront affichées dès qu’un fournisseur de paiement sera activé." icon="cash" />
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    @if ($available && ! $professional)
        <a class="market-link mt-6 inline-flex items-center gap-1.5 text-sm" href="{{ route('professionals.edit') }}"><x-icon name="briefcase" class="size-4" /> Créer ma vitrine pour accéder aux abonnements</a>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-2 lg:items-start">
        <x-panel title="Abonnements actifs">
            @forelse ($subscriptions as $subscription)
                <p class="flex items-center gap-2 border-b border-market-line py-3 text-sm first:pt-0 last:border-0 last:pb-0">
                    <x-icon name="badge-check" class="size-4 shrink-0 text-market-green" />
                    <span>{{ json_decode($subscription->offer, true)['name'] }} · jusqu’au {{ \Illuminate\Support\Carbon::parse($subscription->ends_at)->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}</span>
                </p>
            @empty
                <p class="text-sm text-market-muted">Aucun abonnement actif.</p>
            @endforelse
        </x-panel>

        <x-panel title="Historique des paiements" :padding="'p-0'">
            <ul class="divide-y divide-market-line">
                @forelse ($history as $payment)
                    <li class="px-5 py-3.5">
                        <a class="flex flex-wrap items-center justify-between gap-2 text-sm font-semibold underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('payments.show', $payment->reference) }}">
                            <span>{{ $payment->offer['name'] }}</span>
                            <span class="text-market-muted">{{ $payment->created_at->format('d/m/Y') }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-market-muted">Aucun paiement.</li>
                @endforelse
            </ul>
            @if ($history->hasPages())
                <div class="border-t border-market-line px-5 py-4">{{ $history->links() }}</div>
            @endif
        </x-panel>
    </div>
</x-layout>
