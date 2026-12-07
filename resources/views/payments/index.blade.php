<x-layout title="Promotions et abonnements">
    <h1 class="text-3xl font-semibold">Promotions et abonnements</h1>
    @include('moderation.errors')
    <p class="mt-3">{{ $available ? 'Paiements de démonstration en mode sandbox.' : 'Les achats seront disponibles après activation d’un fournisseur de paiement.' }}</p>
    @foreach (['promotion' => 'Mettre une annonce en avant', 'subscription' => 'Abonnements professionnels'] as $kind => $label)
        <h2 class="mt-6 text-xl font-semibold">{{ $label }}</h2>
        <div class="my-3 grid gap-3 sm:grid-cols-2">
            @forelse ($plans->get($kind, []) as $plan)
                <article class="rounded border p-4">
                    <h3 class="font-semibold">{{ $plan->name }}</h3>
                    <p>{{ number_format($plan->price, 0, ',', ' ') }} {{ $plan->currency === 'XAF' ? 'FCFA' : $plan->currency }} · {{ $plan->duration_days }} jours</p>
                    @if ($plan->quota)<p>Quota de l’offre · {{ $plan->quota }}</p>@endif
                    @if ($plan->benefits)<p class="whitespace-pre-wrap">{{ $plan->benefits }}</p>@endif
                    @if ($available && ($kind === 'promotion' ? $listings->isNotEmpty() : $professional))
                        <form method="post" action="{{ route('payments.checkout') }}" class="mt-3 grid gap-2">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $plan->id }}">
                            <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            @if ($kind === 'promotion')
                                <label class="grid gap-1">Annonce à promouvoir
                                    <select name="listing" required class="rounded border p-2">
                                        @foreach ($listings as $listing)<option value="{{ $listing->id }}">{{ $listing->title }}</option>@endforeach
                                    </select>
                                </label>
                            @endif
                            <x-button type="submit">Choisir {{ $plan->name }}</x-button>
                        </form>
                    @endif
                </article>
            @empty
                <p>Aucune offre disponible.</p>
            @endforelse
        </div>
    @endforeach
    @if ($available && ! $professional)
        <a class="underline" href="{{ route('professionals.edit') }}">Créer ma vitrine pour accéder aux abonnements</a>
    @endif
    <h2 class="mt-6 text-xl font-semibold">Abonnements actifs</h2>
    @forelse ($subscriptions as $subscription)
        <p>{{ json_decode($subscription->offer, true)['name'] }} · jusqu’au {{ \Illuminate\Support\Carbon::parse($subscription->ends_at)->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}</p>
    @empty
        <p>Aucun abonnement actif.</p>
    @endforelse
    <h2 class="mt-6 text-xl font-semibold">Historique des paiements</h2>
    <ul class="my-3 divide-y">
        @forelse ($history as $payment)
            <li class="py-2"><a class="underline" href="{{ route('payments.show', $payment->reference) }}">{{ $payment->offer['name'] }} · {{ $payment->created_at->format('d/m/Y') }}</a></li>
        @empty
            <li>Aucun paiement.</li>
        @endforelse
    </ul>
    {{ $history->links() }}
</x-layout>
