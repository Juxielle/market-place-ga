<x-layout title="Décisions et recours">
    <h1 class="text-3xl font-semibold">Décisions et recours</h1>
    @if (auth()->user()->suspended_at)<p class="mt-3">Votre compte est suspendu.</p>@endif
    @include('moderation.errors')
    @forelse ($reports as $report)
        <article class="my-4 rounded border p-4">
            <h2 class="font-semibold">{{ $report->listing_id ? 'Annonce retirée' : 'Suspension de compte' }} · Décision n° {{ $report->id }}</h2>
            <p>{{ $report->decision_reason }}</p>
            @if ($appeal = $appeals->get($report->id))
                <p>Recours {{ match ($appeal->status) { 'pending' => 'en attente', 'upheld' => 'accepté', 'dismissed' => 'rejeté' } }} @if ($appeal->decision_reason) · {{ $appeal->decision_reason }} @endif</p>
            @elseif ($report->status === 'upheld')
                <form class="mt-3 grid max-w-lg gap-3" method="post" action="{{ route('appeals.store', $report->id) }}">
                    @csrf
                    <x-field name="reason" label="Motif du recours" required minlength="5" maxlength="500" />
                    <x-button type="submit">Déposer un recours</x-button>
                </form>
            @endif
        </article>
    @empty
        <p class="mt-4">Aucune décision à votre encontre.</p>
    @endforelse
</x-layout>
