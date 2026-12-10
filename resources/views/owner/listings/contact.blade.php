<x-layout title="Contact WhatsApp">
    <div class="mx-auto max-w-2xl">
        <x-breadcrumb :items="[
            ['label' => 'Mes annonces', 'url' => route('owner.listings.index')],
            ['label' => 'Contact WhatsApp'],
        ]" />

        <x-page-header eyebrow="Annonce" title="Contact WhatsApp" description="Choisissez si les visiteurs peuvent vous joindre par WhatsApp depuis cette annonce." />

        <x-panel>
            <p class="rounded-xl border border-market-line bg-market-paper/60 px-4 py-3 text-sm leading-6 text-stone-700">
                Si vous activez ce canal, les visiteurs qui choisissent WhatsApp peuvent voir le numéro dans le lien de redirection ou dans WhatsApp.
            </p>
            <form method="post" action="{{ route('owner.contact.store', $listing->reference) }}" class="mt-5 grid gap-4">
                @csrf
                <x-field name="whatsapp_number" label="Numéro international (+241…)" type="tel" :value="$contact?->whatsapp_number" maxlength="16" required />
                <label class="flex items-start gap-2 text-sm"><input class="mt-0.5" name="consent" type="checkbox" value="1" required> J’autorise la transmission de ce numéro aux visiteurs qui utilisent le bouton WhatsApp de cette annonce.</label>
                @error('consent')<p class="text-sm text-red-800">{{ $message }}</p>@enderror
                <div class="flex flex-wrap items-center gap-3">
                    <x-button class="justify-self-start">{{ $contact ? 'Mettre à jour le contact' : 'Activer WhatsApp' }}</x-button>
                    <a class="text-sm font-semibold underline" href="{{ route('owner.listings.edit', $listing->reference) }}">Retour à l’annonce</a>
                </div>
            </form>
            @if ($contact)
                <form method="post" action="{{ route('owner.contact.destroy', $listing->reference) }}" class="mt-5 border-t border-market-line pt-4">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm font-semibold text-red-800 underline">Désactiver WhatsApp</button>
                </form>
            @endif
        </x-panel>
    </div>
</x-layout>
