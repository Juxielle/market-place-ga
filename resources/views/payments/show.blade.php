<x-layout title="Détail du paiement">
    <x-breadcrumb :items="[
        ['label' => 'Promotions et abonnements', 'url' => route('payments.index')],
        ['label' => $payment->offer['name']],
    ]" />

    @php
        $status = match ($payment->status) {
            'pending' => $payment->expires_at->isFuture() ? 'En attente' : 'Expiré',
            'paid' => 'Confirmé', 'failed' => 'Échoué', 'review' => 'À rapprocher',
            'refunded' => 'Remboursé', 'partially_refunded' => 'Partiellement remboursé', 'expired' => 'Expiré',
        };
    @endphp

    <x-page-header eyebrow="Paiement" :title="$payment->offer['name']">
        <span class="market-chip"><x-icon name="clock" class="size-4" /> {{ $status }}</span>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <x-panel title="Détail de la commande">
            <dl class="grid gap-3 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-market-line pb-3">
                    <dt class="text-market-muted">Montant</dt>
                    <dd class="text-lg font-extrabold">{{ number_format($payment->amount, 0, ',', ' ') }} {{ $payment->currency }}</dd>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-market-line pb-3">
                    <dt class="text-market-muted">Durée</dt>
                    <dd class="font-semibold">{{ $payment->offer['duration_days'] }} jours</dd>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-market-line pb-3">
                    <dt class="text-market-muted">État</dt>
                    <dd class="font-semibold">{{ $status }}</dd>
                </div>
                @if ($payment->refunded_amount)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-market-line pb-3">
                        <dt class="text-market-muted">Montant remboursé</dt>
                        <dd class="font-semibold">{{ $payment->refunded_amount }} {{ $payment->currency }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="market-label">Référence</dt>
                    <dd class="mt-1 break-all font-mono text-xs">{{ $payment->reference }}</dd>
                </div>
            </dl>
        </x-panel>

        @if ($available && $payment->status === 'pending' && $payment->expires_at->isFuture())
            <x-panel title="Mode démonstration" description="Aucun débit réel n’est effectué.">
                <form method="post" action="{{ route('payments.simulate', $payment->reference) }}" class="grid gap-3">
                    @csrf
                    <x-button type="submit" name="result" value="paid">Simuler un paiement accepté</x-button>
                    <button class="text-sm font-semibold text-red-800 underline" type="submit" name="result" value="failed">Simuler un échec</button>
                </form>
            </x-panel>
        @endif
    </div>
</x-layout>
