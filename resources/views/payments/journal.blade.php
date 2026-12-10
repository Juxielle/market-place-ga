<x-layout title="Journal du paiement">
    <x-breadcrumb :items="[
        ['label' => 'Monétisation', 'url' => route('monetization.index', ['section' => 'payments'])],
        ['label' => 'Journal du paiement'],
    ]" />

    <x-page-header eyebrow="Administration" title="Journal du paiement" :description="$payment->reference.' · '.$payment->provider.' · '.$payment->offer['name']">
        <span class="market-chip"><x-icon name="cash" class="size-4" /> {{ $payment->amount }} {{ $payment->currency }} · {{ $payment->status }}</span>
    </x-page-header>

    <div class="grid gap-6">
        <x-panel title="Confirmations signées" :padding="'p-0'">
            <ul class="divide-y divide-market-line">
                @forelse ($events as $event)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 text-sm">
                        <span class="font-semibold">{{ match ($event->type) { 'paid' => 'Paiement reçu', 'failed' => 'Échec', 'refunded' => 'Remboursement' } }}</span>
                        <span class="text-market-muted">{{ $event->created_at }}</span>
                        <span class="w-full break-all font-mono text-xs text-market-muted sm:w-auto">{{ $event->event_id }}</span>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-market-muted">Aucun événement.</li>
                @endforelse
            </ul>
            @if ($events->hasPages())
                <div class="border-t border-market-line px-5 py-4">{{ $events->links() }}</div>
            @endif
        </x-panel>

        <x-panel title="Décisions internes" :padding="'p-0'">
            <ul class="divide-y divide-market-line">
                @forelse ($decisions as $decision)
                    @php($details = json_decode($decision->details, true))
                    <li class="px-5 py-3.5 text-sm">
                        <p class="font-semibold">{{ $details['amount'] }} {{ $payment->currency }} · {{ $details['reason'] }}</p>
                        <p class="mt-1 text-market-muted">{{ $decision->created_at }}</p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-market-muted">Aucune intervention.</li>
                @endforelse
            </ul>
        </x-panel>
    </div>
</x-layout>
