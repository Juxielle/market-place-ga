<section aria-label="Historique des messages" class="mt-6 rounded-2xl border border-stone-200 bg-white p-4 sm:p-6"
    @if ($messages->onFirstPage()) wire:poll.visible.15s @endif>
    <div class="mb-4">{{ $messages->links() }}</div>
    <ol class="grid gap-3">
        @forelse ($messages->getCollection()->reverse() as $message)
            @php($mine = $message->sender_id === auth()->id())
            <li wire:key="message-{{ $message->reference }}" @class(['w-fit max-w-[90%] rounded-xl p-3', 'justify-self-end bg-emerald-100' => $mine, 'bg-stone-100' => ! $mine])>
                <p class="whitespace-pre-wrap break-words">{{ $message->moderated_at ? 'Message retiré par la modération.' : $message->body }}</p>
                <p class="mt-2 text-xs text-stone-600">
                    {{ $mine ? 'Vous' : 'Votre contact' }} · {{ $message->created_at->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}
                    @if ($mine) · {{ $otherRead >= $message->id ? 'Lu' : 'Envoyé' }} @endif
                </p>
                @unless ($mine)
                    <details class="mt-2 text-xs" wire:ignore.self>
                        <summary class="cursor-pointer underline">Signaler ce message</summary>
                        <form method="post" action="{{ route('messages.report', [$conversation->reference, $message->reference]) }}" class="mt-2 grid gap-2">
                            @csrf
                            <label for="reason-{{ $message->reference }}">Motif du signalement</label>
                            <input id="reason-{{ $message->reference }}" name="reason" minlength="5" maxlength="500" required class="rounded border border-stone-400 bg-white p-2">
                            <button class="justify-self-start font-semibold underline">Envoyer le signalement</button>
                        </form>
                    </details>
                @endunless
            </li>
        @empty
            <li class="text-stone-600">Envoyez le premier message pour démarrer l’échange.</li>
        @endforelse
    </ol>
</section>
