<x-layout title="Messagerie">
    <h1 class="text-3xl font-semibold">Messagerie</h1>
    @if ($unread)
        <p class="mt-2 text-sm text-emerald-900">{{ $unread }} {{ $unread === 1 ? 'notification non lue' : 'notifications non lues' }}</p>
    @endif
    <ul class="mt-6 grid gap-3">
        @forelse ($conversations as $conversation)
            @php($other = $conversation->participants->firstWhere('id', $conversation->counterpart(auth()->user())))
            <li>
                <a class="block rounded-xl border border-stone-200 bg-white p-4 hover:border-emerald-800" href="{{ route('messages.show', $conversation->reference) }}">
                    <span class="font-semibold">{{ $conversation->listing->title }}</span>
                    <span class="mt-1 block text-sm text-stone-600">{{ $other->name }}</span>
                </a>
            </li>
        @empty
            <li><x-empty-state title="Aucune conversation" description="Ouvrez une annonce et choisissez « Envoyer un message » pour contacter son propriétaire." :href="route('catalog.index')" action="Voir les annonces" /></li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $conversations->links() }}</div>
</x-layout>
