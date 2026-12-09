<x-layout title="Vérification de la collecte">
    <a class="underline" href="{{ route('collection.index') }}">Collecte</a>
    <h1 class="mt-4 text-3xl font-semibold">{{ $record->listing->title }}</h1>
    <p class="mt-2 text-sm">{{ $record->listing->category->name }} · {{ $record->listing->location->displayName() }} · {{ \App\Models\Listing::TYPES[$record->listing->transaction_type] }} · {{ $record->listing->priceLabel() }} @if ($record->listing->negotiable) · Négociable @endif</p>
    @foreach ($record->listing->values as $value)
        <p class="mt-1 text-sm">{{ $value->definition->label }} · {{ $value->value }}</p>
    @endforeach
    <p class="mt-3 whitespace-pre-line">{{ $record->listing->description }}</p>
    <dl class="my-4">
        <dt class="font-semibold">Propriétaire et contact privés</dt>
        <dd>{{ $record->owner_name }} · {{ $record->owner_contact }}</dd>
        <dt class="mt-2 font-semibold">Source</dt>
        <dd>{{ \App\Models\CollectionRecord::SOURCES[$record->source] }}</dd>
    </dl>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($record->listing->images as $image)
            <img class="w-full rounded-lg" src="{{ route('collection.photo', [$record, $image->reference]) }}" alt="Photo {{ $loop->iteration }}">
        @endforeach
    </div>
    @if ($errors->any())
        <ul role="alert" class="my-4 list-inside list-disc text-red-800">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    @if ($record->status === 'pending' && auth()->id() !== $record->collector_id)
        <form method="post" action="{{ route('collection.publish', $record) }}" class="my-5 grid max-w-xl gap-4">
            @csrf
            <x-field name="proof_reference" label="Référence privée de la preuve vérifiée" required maxlength="500" />
            <x-field name="agreed_on" label="Date de l’accord" type="date" required />
            <label class="grid gap-1">Canal de l’accord
                <select name="channel" required class="rounded-lg border border-stone-400 p-2">
                    @foreach (['field' => 'En personne', 'call' => 'Appel', 'whatsapp' => 'WhatsApp', 'email' => 'E-mail', 'other' => 'Autre'] as $key => $label)
                        <option value="{{ $key }}" @selected(old('channel') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label><input type="checkbox" name="text_allowed" value="1" required> Le propriétaire autorise la publication du texte et des informations affichées.</label>
            @if ($record->listing->images->isNotEmpty())
                <label><input type="checkbox" name="images_allowed" value="1" required> Le propriétaire autorise la publication de toutes les photos affichées.</label>
            @endif
            <x-button type="submit">Confirmer l’autorisation et publier</x-button>
        </form>
    @endif
    @if ($record->authorization)
        <p class="my-4">Accord du {{ $record->authorization->agreed_on->format('d/m/Y') }} · {{ $record->authorization->proof_reference }}</p>
    @endif
    @if ($record->status === 'published' && $record->listing->owner_id === null)
        <p class="mt-4">Échéance de visibilité · {{ $record->listing->expires_at->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}</p>
        <form class="mt-3" method="post" action="{{ route('collection.availability', $record) }}">
            @csrf
            <x-button type="submit">Confirmer la disponibilité auprès du propriétaire</x-button>
        </form>
    @endif
    @php($outcome = ['sale' => 'sold', 'rental' => 'rented'][$record->listing->transaction_type] ?? null)
    @if ($outcome && $record->status === 'published' && $record->listing->owner_id === null && $record->listing->status === 'published')
        <form class="mt-4" method="post" action="{{ route('collection.close', $record) }}">
            @csrf
            <button class="rounded-lg border border-stone-400 px-4 py-2 font-semibold" type="submit" name="outcome" value="{{ $outcome }}">
                {{ $outcome === 'sold' ? 'Marquer comme vendue' : 'Marquer comme louée' }}
            </button>
        </form>
    @endif
    @if (in_array($record->status, ['sold', 'rented'], true))
        <p class="mt-4 font-semibold">{{ $record->status === 'sold' ? 'Annonce vendue' : 'Annonce louée' }}</p>
    @endif
    @if ($record->claims->isNotEmpty())
        <h2 class="mt-6 text-xl font-semibold">Revendications</h2>
        @foreach ($record->claims as $claim)
            <div class="my-4 border-t border-stone-200 pt-3">
                <p>{{ $claim->claimant->name }} · {{ $claim->claimant->email }} · {{ match ($claim->status) {
                    'pending' => 'En attente', 'approved' => 'Approuvée', 'rejected' => 'Rejetée', 'superseded' => 'Clôturée',
                } }}</p>
                @if ($claim->status === 'pending' && $record->status === 'published' && $record->listing->owner_id === null)
                    <form class="mt-3 grid max-w-xl gap-3" method="post" action="{{ route('collection.claim.decide', [$record, $claim]) }}">
                        @csrf
                        <x-field name="verification_reference" label="Référence privée de la vérification ou motif du rejet" required maxlength="500" />
                        <label><input type="checkbox" name="identity_verified" value="1"> J’ai vérifié l’identité ou le contrôle des coordonnées d’origine du propriétaire.</label>
                        <div class="flex gap-3">
                            <x-button type="submit" name="decision" value="approved">Transférer l’annonce</x-button>
                            <button type="submit" name="decision" value="rejected" class="underline">Rejeter</button>
                        </div>
                    </form>
                @endif
            </div>
        @endforeach
    @endif
    @if (! in_array($record->status, ['withdrawn', 'sold', 'rented'], true))
        <form class="mt-5" method="post" action="{{ route('collection.withdraw', $record) }}">
            @csrf
            <button class="font-semibold text-red-800 underline" type="submit">Retirer l’annonce</button>
        </form>
    @endif
</x-layout>
