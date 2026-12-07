<x-layout title="Signalements et recours">
    <h1 class="text-3xl font-semibold">Signalements et recours</h1>
    @include('moderation.errors')
    <h2 class="mt-6 text-xl font-semibold">Annonces et comptes</h2>
    @forelse ($reports as $report)
        <article class="my-3 rounded border p-4">
            <h3 class="font-semibold">@if ($report->listing_reference)<a class="underline" href="{{ route('administration.listing', $report->listing_reference) }}">{{ $report->title }}</a>@else{{ $report->name }}@endif</h3>
            <p>{{ $report->reason }}</p>
            @if ($report->status === 'pending')
                @include('moderation.decision', ['action' => route('content-moderation.decide', $report->id), 'accept' => $report->listing_id ? 'Masquer l’annonce' : 'Suspendre le compte'])
            @else
                <p>{{ match ($report->status) { 'upheld' => 'Retenu', 'dismissed' => 'Rejeté', 'overturned' => 'Annulé après recours' } }} · {{ $report->decision_reason }}</p>
            @endif
        </article>
    @empty
        <p>Aucun signalement.</p>
    @endforelse
    {{ $reports->links() }}
    <h2 class="mt-6 text-xl font-semibold">Recours en attente</h2>
    @forelse ($appeals as $appeal)
        <article class="my-3 rounded border p-4">
            <p>Signalement n° {{ $appeal->content_report_id }}</p>
            <p>{{ $appeal->reason }}</p>
            @include('moderation.decision', ['action' => route('content-moderation.appeal', $appeal->id), 'accept' => 'Accepter le recours'])
        </article>
    @empty
        <p>Aucun recours en attente.</p>
    @endforelse
    {{ $appeals->links() }}
</x-layout>
