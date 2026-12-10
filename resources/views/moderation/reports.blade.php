<x-layout title="Signalements de messages">
    <x-breadcrumb :items="[
        ['label' => 'Administration', 'url' => route('backoffice')],
        ['label' => 'Signalements de messages'],
    ]" />

    <x-page-header eyebrow="Modération" title="Signalements de messages" description="Examinez les messages signalés et prenez une décision motivée.">
        <nav aria-label="Statut des signalements" class="flex flex-wrap gap-2">
            @foreach (['pending' => 'En attente', 'upheld' => 'Retenus', 'dismissed' => 'Rejetés'] as $key => $label)
                <a @if ($status === $key) aria-current="page" @endif
                    @class(['market-chip shrink-0', 'market-chip-active' => $status === $key]) href="{{ route('moderation.reports', ['status' => $key]) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </x-page-header>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4">
        @forelse ($reports as $report)
            <article class="market-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="font-bold">Message de {{ $report->sender }}</h2>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-market-paper px-3 py-1 text-xs font-bold text-market-green"><x-icon name="chat" class="size-3.5" /> Message signalé</span>
                </div>
                <blockquote class="mt-3 whitespace-pre-wrap break-words rounded-xl border-l-4 border-market-gold bg-market-paper/60 px-4 py-3 text-sm leading-6">{{ $report->body }}</blockquote>
                <p class="mt-3 text-sm text-market-muted">Signalé par {{ $report->reporter }} · {{ $report->reason }}</p>
                @if ($status === 'pending')
                    <form class="mt-4 grid max-w-xl gap-3 border-t border-market-line pt-4" method="post" action="{{ route('moderation.reports.decide', $report->id) }}">
                        @csrf
                        <x-field name="reason" label="Motif de la décision" required minlength="5" maxlength="500" />
                        <div class="flex flex-wrap items-center gap-3">
                            <x-button type="submit" name="decision" value="upheld">Retenir et masquer le message</x-button>
                            <button class="text-sm font-semibold text-red-800 underline" type="submit" name="decision" value="dismissed">Rejeter</button>
                        </div>
                    </form>
                @endif
            </article>
        @empty
            <x-empty-state title="Aucun signalement dans ce statut" description="Les nouveaux signalements de messages apparaîtront ici." icon="flag" />
        @endforelse
    </div>

    <div class="mt-6">{{ $reports->links() }}</div>
</x-layout>
