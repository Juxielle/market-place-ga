<x-layout title="Détail du paiement">
    <a class="underline" href="{{ route('payments.index') }}">Promotions et abonnements</a>
    <h1 class="mt-4 text-3xl font-semibold">{{ $payment->offer['name'] }}</h1>
    <p class="mt-2">{{ number_format($payment->amount, 0, ',', ' ') }} {{ $payment->currency }} · {{ $payment->offer['duration_days'] }} jours</p>
    <p class="mt-2 break-all">Référence · {{ $payment->reference }}</p>
    <p class="mt-2">État · {{ match ($payment->status) {
        'pending' => $payment->expires_at->isFuture() ? 'En attente' : 'Expiré',
        'paid' => 'Confirmé', 'failed' => 'Échoué', 'review' => 'À rapprocher',
        'refunded' => 'Remboursé', 'partially_refunded' => 'Partiellement remboursé', 'expired' => 'Expiré',
    } }}</p>
    @if ($payment->refunded_amount)<p>Montant remboursé · {{ $payment->refunded_amount }} {{ $payment->currency }}</p>@endif
    @if ($available && $payment->status === 'pending' && $payment->expires_at->isFuture())
        <form method="post" action="{{ route('payments.simulate', $payment->reference) }}" class="mt-4 flex flex-wrap gap-4">
            @csrf
            <x-button type="submit" name="result" value="paid">Simuler un paiement accepté</x-button>
            <button class="underline" type="submit" name="result" value="failed">Simuler un échec</button>
        </form>
    @endif
</x-layout>
