<x-layout title="Conversation">
    @php($service = app(\App\Services\ConversationService::class))
    @php($ownBlock = $service->ownBlock(auth()->user(), $conversation)->exists())
    @php($blocked = $service->blocked(auth()->user(), $conversation))
    <a class="text-sm font-semibold underline" href="{{ route('messages.index') }}">Toutes mes conversations</a>
    <h1 class="mt-4 break-words text-3xl font-semibold">{{ $conversation->listing->title }}</h1>
    @if ($errors->any())
        <ul role="alert" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-900">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <livewire:conversation-history :reference="$conversation->reference" />
    @if ($blocked)
        <p class="mt-5 rounded-lg bg-stone-200 p-3 text-sm">L’envoi de messages est indisponible dans cette conversation.</p>
    @else
        <form method="post" action="{{ route('messages.send', $conversation->reference) }}" class="mt-5 grid gap-3">
            @csrf
            <label class="font-semibold" for="body">Message</label>
            <textarea class="rounded-xl border border-stone-300 bg-white p-3" id="body" name="body" rows="3" maxlength="2000" required>{{ is_string(old('body')) ? old('body') : '' }}</textarea>
            <x-button class="justify-self-start">Envoyer</x-button>
        </form>
    @endif
    <form method="post" action="{{ route($ownBlock ? 'messages.unblock' : 'messages.block', $conversation->reference) }}" class="mt-7">
        @csrf
        @if ($ownBlock) @method('DELETE') @endif
        <button class="text-sm font-semibold underline">{{ $ownBlock ? 'Débloquer ce contact' : 'Bloquer ce contact' }}</button>
    </form>
</x-layout>
