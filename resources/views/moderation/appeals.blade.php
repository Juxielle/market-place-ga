<x-layout title="Décisions et recours">
    <x-page-header eyebrow="Espace personnel" title="Décisions et recours" description="Consultez les décisions qui vous concernent et suivez vos recours." />

    @if (auth()->user()->suspended_at)
        <p role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-950">Votre compte est suspendu.</p>
    @endif

    @include('moderation.errors')

    <div class="grid gap-4">
        @forelse ($reports as $report)
            <article class="market-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="font-bold">{{ $report->listing_id ? 'Annonce retirée' : 'Suspension de compte' }} · Décision n° {{ $report->id }}</h2>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-market-paper px-3 py-1 text-xs font-bold text-market-green"><x-icon name="shield-check" class="size-3.5" /> Décision</span>
                </div>
                <p class="mt-2 text-sm text-stone-700">{{ $report->decision_reason }}</p>
                @if ($appeal = $appeals->get($report->id))
                    <p class="mt-3 inline-flex rounded-full bg-market-paper px-3 py-1 text-xs font-semibold text-market-muted">Recours {{ match ($appeal->status) { 'pending' => 'en attente', 'upheld' => 'accepté', 'dismissed' => 'rejeté' } }} @if ($appeal->decision_reason) · {{ $appeal->decision_reason }} @endif</p>
                @elseif ($report->status === 'upheld')
                    <form class="mt-4 grid max-w-lg gap-3 border-t border-market-line pt-4" method="post" action="{{ route('appeals.store', $report->id) }}">
                        @csrf
                        <x-field name="reason" label="Motif du recours" required minlength="5" maxlength="500" />
                        <x-button type="submit" class="justify-self-start">Déposer un recours</x-button>
                    </form>
                @endif
            </article>
        @empty
            <x-empty-state title="Aucune décision à votre encontre" description="Vous n’avez aucune décision à consulter pour le moment." icon="shield-check" />
        @endforelse
    </div>
</x-layout>
