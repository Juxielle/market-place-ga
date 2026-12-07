<x-layout title="Journal du paiement">
    <a class="underline" href="{{ route('monetization.index', ['section' => 'payments']) }}">Retour aux paiements</a>
    <h1 class="mt-4 text-3xl font-semibold">Journal du paiement</h1>
    <p class="mt-3 break-all">{{ $payment->reference }} · {{ $payment->provider }} · {{ $payment->offer['name'] }}</p>
    <p>{{ $payment->amount }} {{ $payment->currency }} · {{ $payment->status }}</p>
    <h2 class="mt-6 text-xl font-semibold">Confirmations signées</h2>
    <ul class="divide-y">
        @forelse ($events as $event)
            <li class="break-all py-2">{{ $event->created_at }} · {{ match ($event->type) { 'paid' => 'Paiement reçu', 'failed' => 'Échec', 'refunded' => 'Remboursement' } }} · {{ $event->event_id }}</li>
        @empty
            <li>Aucun événement.</li>
        @endforelse
    </ul>
    {{ $events->links() }}
    <h2 class="mt-6 text-xl font-semibold">Décisions internes</h2>
    <ul class="divide-y">
        @forelse ($decisions as $decision)
            @php($details = json_decode($decision->details, true))
            <li class="py-2">{{ $decision->created_at }} · {{ $details['amount'] }} {{ $payment->currency }} · {{ $details['reason'] }}</li>
        @empty
            <li>Aucune intervention.</li>
        @endforelse
    </ul>
</x-layout>
