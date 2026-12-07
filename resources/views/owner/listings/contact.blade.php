<x-layout title="Contact WhatsApp">
    <div class="mx-auto max-w-xl">
        <a href="{{ route('owner.listings.edit', $listing->reference) }}" class="text-sm font-semibold underline">Retour à l’annonce</a>
        <h1 class="mt-4 text-3xl font-semibold">Contact WhatsApp</h1>
        <p class="mt-3">Si vous activez ce canal, les visiteurs qui choisissent WhatsApp peuvent voir le numéro dans le lien de redirection ou dans WhatsApp.</p>
        <form method="post" action="{{ route('owner.contact.store', $listing->reference) }}" class="mt-6 grid gap-4 rounded-xl border border-stone-200 bg-white p-5">
            @csrf
            <x-field name="whatsapp_number" label="Numéro international (+241…)" type="tel" :value="$contact?->whatsapp_number" maxlength="16" required />
            <label class="flex items-start gap-2 text-sm"><input name="consent" type="checkbox" value="1" required> J’autorise la transmission de ce numéro aux visiteurs qui utilisent le bouton WhatsApp de cette annonce.</label>
            @error('consent')<p class="text-sm text-red-800">{{ $message }}</p>@enderror
            <x-button class="justify-self-start">{{ $contact ? 'Mettre à jour le contact' : 'Activer WhatsApp' }}</x-button>
        </form>
        @if ($contact)
            <form method="post" action="{{ route('owner.contact.destroy', $listing->reference) }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button class="font-semibold text-red-800 underline">Désactiver WhatsApp</button>
            </form>
        @endif
    </div>
</x-layout>
