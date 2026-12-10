<x-layout title="Conversation">
    @php($service = app(\App\Services\ConversationService::class))
    @php($ownBlock = $service->ownBlock(auth()->user(), $conversation)->exists())
    @php($blocked = $service->blocked(auth()->user(), $conversation))

    <x-breadcrumb :items="[
        ['label' => 'Messagerie', 'url' => route('messages.index')],
        ['label' => $conversation->listing->title],
    ]" />

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="market-eyebrow">Conversation</p>
            <h1 class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $conversation->listing->title }}</h1>
        </div>
        <a class="market-chip shrink-0" href="{{ route('catalog.show', $conversation->listing->reference) }}"><x-icon name="external" class="size-4" /> Voir l’annonce</a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6">
        <livewire:conversation-history :reference="$conversation->reference" />
    </div>

    @if ($blocked)
        <p class="mt-5 rounded-2xl border border-market-line bg-market-paper px-4 py-3 text-sm">L’envoi de messages est indisponible dans cette conversation.</p>
    @else
        <form method="post" action="{{ route('messages.send', $conversation->reference) }}" class="market-card mt-5 grid gap-3 p-4 sm:p-5">
            @csrf
            <label class="font-semibold" for="body">Message</label>
            <textarea class="market-input" id="body" name="body" rows="3" maxlength="2000" required>{{ is_string(old('body')) ? old('body') : '' }}</textarea>
            <x-button class="justify-self-start"><x-icon name="send" class="size-4" /> Envoyer</x-button>
        </form>
    @endif

    <form method="post" action="{{ route($ownBlock ? 'messages.unblock' : 'messages.block', $conversation->reference) }}" class="mt-7 border-t border-market-line pt-4">
        @csrf
        @if ($ownBlock) @method('DELETE') @endif
        <button class="text-sm font-semibold text-red-800 underline">{{ $ownBlock ? 'Débloquer ce contact' : 'Bloquer ce contact' }}</button>
    </form>
</x-layout>
