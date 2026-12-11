<x-layout title="Signalements et recours">
    <x-breadcrumb :items="[
        ['label' => 'Administration', 'url' => route('backoffice')],
        ['label' => 'Signalements et recours'],
    ]" />

    <x-page-header eyebrow="Modération" title="Signalements et recours" description="Traitez les signalements d’annonces et de comptes, puis les recours déposés." />

    @include('moderation.errors')

    <x-panel title="Annonces et comptes">
        <div class="grid gap-4">
            @forelse ($reports as $report)
                <article class="rounded-2xl border border-market-line bg-market-paper/40 p-4">
                    <h3 class="font-semibold">@if ($report->listing_reference)<a class="underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('administration.listing', $report->listing_reference) }}">{{ $report->title }}</a>@else{{ $report->name }}@endif</h3>
                    <p class="mt-1 text-sm text-stone-700">{{ $report->reason }}</p>
                    @if ($report->status === 'pending')
                        @include('moderation.decision', ['action' => route('content-moderation.decide', $report->id), 'accept' => $report->listing_id ? 'Masquer l’annonce' : 'Suspendre le compte'])
                    @else
                        <p class="mt-3 inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-market-muted">{{ match ($report->status) { 'upheld' => 'Retenu', 'dismissed' => 'Rejeté', 'overturned' => 'Annulé après recours' } }} · {{ $report->decision_reason }}</p>
                    @endif
                </article>
            @empty
                <x-empty-state title="Aucun signalement" description="Les signalements d’annonces et de comptes apparaîtront ici." icon="shield-check" />
            @endforelse
        </div>
        <div class="mt-5">{{ $reports->links() }}</div>
    </x-panel>

    <x-panel class="mt-6" title="Recours en attente">
        <div class="grid gap-4">
            @forelse ($appeals as $appeal)
                <article class="rounded-2xl border border-market-line bg-market-paper/40 p-4">
                    <p class="text-sm font-semibold">Signalement n° {{ $appeal->content_report_id }}</p>
                    <p class="mt-1 text-sm text-stone-700">{{ $appeal->reason }}</p>
                    @include('moderation.decision', ['action' => route('content-moderation.appeal', $appeal->id), 'accept' => 'Accepter le recours'])
                </article>
            @empty
                <x-empty-state title="Aucun recours en attente" description="Les recours déposés par les membres apparaîtront ici." icon="flag" />
            @endforelse
        </div>
        <div class="mt-5">{{ $appeals->links() }}</div>
    </x-panel>
</x-layout>
