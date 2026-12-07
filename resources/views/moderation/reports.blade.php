<x-layout title="Signalements de messages">
    <a class="underline" href="{{ route('backoffice') }}">Administration</a>
    <h1 class="mt-4 text-3xl font-semibold">Signalements de messages</h1>
    <nav class="my-4 flex flex-wrap gap-4" aria-label="Statut des signalements">
        @foreach (['pending' => 'En attente', 'upheld' => 'Retenus', 'dismissed' => 'Rejetés'] as $key => $label)
            <a class="underline" href="{{ route('moderation.reports', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($errors->any())
        <ul role="alert" class="my-4 list-inside list-disc text-red-800">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    @forelse ($reports as $report)
        <article class="my-4 rounded-lg border border-stone-200 p-4">
            <h2 class="font-semibold">Message de {{ $report->sender }}</h2>
            <blockquote class="my-2 whitespace-pre-wrap break-words">{{ $report->body }}</blockquote>
            <p class="text-sm">Signalé par {{ $report->reporter }} · {{ $report->reason }}</p>
            @if ($status === 'pending')
                <form class="mt-4 grid max-w-xl gap-3" method="post" action="{{ route('moderation.reports.decide', $report->id) }}">
                    @csrf
                    <x-field name="reason" label="Motif de la décision" required minlength="5" maxlength="500" />
                    <div class="flex gap-3">
                        <x-button type="submit" name="decision" value="upheld">Retenir et masquer le message</x-button>
                        <button class="underline" type="submit" name="decision" value="dismissed">Rejeter</button>
                    </div>
                </form>
            @endif
        </article>
    @empty
        <p>Aucun signalement dans ce statut.</p>
    @endforelse
    {{ $reports->links() }}
</x-layout>
