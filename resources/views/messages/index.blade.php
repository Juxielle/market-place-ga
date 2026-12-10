<x-layout title="Messagerie">
    <x-page-header eyebrow="Espace personnel" title="Messagerie" description="Retrouvez vos échanges avec les acheteurs et les vendeurs.">
        @if ($unread)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-market-gold/40 px-3 py-1.5 text-xs font-bold text-market-ink"><x-icon name="bell" class="size-3.5" /> {{ $unread }} {{ $unread === 1 ? 'notification non lue' : 'notifications non lues' }}</span>
        @endif
    </x-page-header>

    <ul class="grid gap-3">
        @forelse ($conversations as $conversation)
            @php($other = $conversation->participants->firstWhere('id', $conversation->counterpart(auth()->user())))
            <li>
                <a class="group flex items-center gap-4 rounded-2xl border border-market-line bg-white p-4 transition hover:border-market-green/40 hover:shadow-[0_12px_28px_-20px_#17282466]" href="{{ route('messages.show', $conversation->reference) }}">
                    <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-2xl bg-market-paper text-sm font-bold text-market-green">{{ mb_strtoupper(mb_substr($other->name ?? '?', 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold">{{ $conversation->listing->title }}</span>
                        <span class="mt-0.5 block truncate text-sm text-market-muted">{{ $other->name }}</span>
                    </span>
                    <x-icon name="chevron-right" class="size-4 shrink-0 text-market-muted transition group-hover:translate-x-0.5 group-hover:text-market-green" />
                </a>
            </li>
        @empty
            <li><x-empty-state title="Aucune conversation" description="Ouvrez une annonce et choisissez « Envoyer un message » pour contacter son propriétaire." :href="route('catalog.index')" action="Voir les annonces" icon="chat" /></li>
        @endforelse
    </ul>
</x-layout>
