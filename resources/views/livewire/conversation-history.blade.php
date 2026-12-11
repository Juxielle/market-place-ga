<section aria-label="Historique des messages" class="mt-6 overflow-hidden rounded-2xl border border-market-line bg-white"
    @if ($messages->onFirstPage()) wire:poll.visible.15s @endif>
    @if ($messages->hasPages())
        <div class="border-b border-market-line bg-market-paper/50 px-4 py-2">{{ $messages->links() }}</div>
    @endif

    <ol class="grid gap-3 p-4 sm:p-6">
        @forelse ($messages->getCollection()->reverse() as $message)
            @php($mine = $message->sender_id === auth()->id())
            <li wire:key="message-{{ $message->reference }}"
                @class([
                    'w-fit max-w-[90%] rounded-2xl border px-4 py-3',
                    'justify-self-end border-emerald-100 bg-emerald-50' => $mine,
                    'border-market-line bg-market-paper/70' => ! $mine,
                ])>
                <p class="whitespace-pre-wrap break-words text-sm leading-6 text-stone-800">{{ $message->moderated_at ? 'Message retiré par la modération.' : $message->body }}</p>
                <p class="mt-2 text-xs text-market-muted">
                    {{ $mine ? 'Vous' : 'Votre contact' }} · {{ $message->created_at->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}
                    @if ($mine) · {{ $otherRead >= $message->id ? 'Lu' : 'Envoyé' }} @endif
                </p>
                @unless ($mine)
                    <details class="mt-2 text-xs" wire:ignore.self>
                        <summary class="cursor-pointer font-semibold text-market-muted underline decoration-market-muted/40 underline-offset-2">Signaler ce message</summary>
                        <form method="post" action="{{ route('messages.report', [$conversation->reference, $message->reference]) }}" class="mt-2 grid gap-2">
                            @csrf
                            <label class="font-semibold text-stone-700" for="reason-{{ $message->reference }}">Motif du signalement</label>
                            <input id="reason-{{ $message->reference }}" name="reason" minlength="5" maxlength="500" required class="market-input text-sm">
                            <button class="justify-self-start text-sm font-semibold text-red-800 underline">Envoyer le signalement</button>
                        </form>
                    </details>
                @endunless
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-market-line bg-market-paper/50 px-4 py-8 text-center text-sm text-market-muted">
                Envoyez le premier message pour démarrer l’échange.
            </li>
        @endforelse
    </ol>
</section>
