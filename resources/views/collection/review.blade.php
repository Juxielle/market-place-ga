<x-layout title="Vérification de la collecte">
    <x-breadcrumb :items="[
        ['label' => 'Collecte', 'url' => route('collection.index')],
        ['label' => $record->listing->title],
    ]" />

    <x-page-header eyebrow="Vérification de collecte" :title="$record->listing->title" :description="$record->listing->category->name.' · '.$record->listing->location->displayName().' · '.\App\Models\Listing::TYPES[$record->listing->transaction_type].' · '.$record->listing->priceLabel().($record->listing->negotiable ? ' · Négociable' : '')">
        <div class="flex flex-wrap gap-2">
            <span class="market-chip"><x-icon name="tag" class="size-4" /> {{ \App\Models\CollectionRecord::SOURCES[$record->source] }}</span>
            <span class="market-chip"><x-icon name="archive" class="size-4" /> {{ match ($record->status) {
                'pending' => 'Autorisation à vérifier', 'published' => 'Publiée', 'withdrawn' => 'Retirée', 'sold' => 'Vendue', 'rented' => 'Louée',
            } }}</span>
        </div>
    </x-page-header>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
        <div class="grid gap-6">
            <x-panel title="Description">
                <p class="whitespace-pre-line break-words text-sm leading-7 text-stone-700">{{ $record->listing->description }}</p>
            </x-panel>

            @if ($record->listing->values->isNotEmpty())
                <x-panel title="Caractéristiques">
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach ($record->listing->values as $value)
                            <div class="rounded-xl border border-market-line bg-market-paper/40 px-4 py-3">
                                <dt class="text-xs font-bold tracking-wide text-market-muted uppercase">{{ $value->definition->label }}</dt>
                                <dd class="mt-1 text-sm font-semibold">{{ $value->value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </x-panel>
            @endif

            @include('catalog.detail-groups', ['listing' => $record->listing, 'profile' => $record->listing->detailProfile()])

            <x-panel title="Revendications">
                @forelse ($record->claims as $claim)
                    <div class="border-b border-market-line py-4 first:pt-0 last:border-0 last:pb-0">
                        <p class="text-sm"><span class="font-semibold">{{ $claim->claimant->name }}</span> · {{ $claim->claimant->email }} · {{ match ($claim->status) {
                            'pending' => 'En attente', 'approved' => 'Approuvée', 'rejected' => 'Rejetée', 'superseded' => 'Clôturée',
                        } }}</p>
                        @if ($claim->status === 'pending' && $record->status === 'published' && $record->listing->owner_id === null)
                            <form class="mt-3 grid max-w-xl gap-3" method="post" action="{{ route('collection.claim.decide', [$record, $claim]) }}">
                                @csrf
                                <x-field name="verification_reference" label="Référence privée de la vérification ou motif du rejet" required maxlength="500" />
                                <label class="flex items-start gap-2 text-sm"><input class="mt-0.5" type="checkbox" name="identity_verified" value="1"> J’ai vérifié l’identité ou le contrôle des coordonnées d’origine du propriétaire.</label>
                                <div class="flex flex-wrap items-center gap-3">
                                    <x-button type="submit" name="decision" value="approved">Transférer l’annonce</x-button>
                                    <button type="submit" name="decision" value="rejected" class="text-sm font-semibold text-red-800 underline">Rejeter</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-market-muted">Aucune revendication.</p>
                @endforelse
            </x-panel>
        </div>

        <aside class="grid gap-4 lg:sticky lg:top-24">
            <x-panel title="Photos" :padding="'p-4'">
                @if ($record->listing->images->isNotEmpty())
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($record->listing->images as $image)
                            <img class="aspect-square w-full rounded-xl object-cover" src="{{ route('collection.photo', [$record, $image->reference]) }}" alt="Photo {{ $loop->iteration }}" loading="lazy">
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-market-muted">Aucune photo.</p>
                @endif
            </x-panel>

            <x-panel title="Propriétaire et contact privés" :padding="'p-4'">
                <dl class="grid gap-3 text-sm">
                    <div>
                        <dt class="market-label">Propriétaire</dt>
                        <dd class="mt-1 font-semibold">{{ $record->owner_name }}</dd>
                    </div>
                    <div>
                        <dt class="market-label">Contact</dt>
                        <dd class="mt-1 break-words font-semibold">{{ $record->owner_contact }}</dd>
                    </div>
                    <div>
                        <dt class="market-label">Source</dt>
                        <dd class="mt-1">{{ \App\Models\CollectionRecord::SOURCES[$record->source] }}</dd>
                    </div>
                </dl>
            </x-panel>

            @if ($record->authorization)
                <x-panel title="Autorisation" :padding="'p-4'">
                    <p class="text-sm">Accord du {{ $record->authorization->agreed_on->format('d/m/Y') }} · {{ $record->authorization->proof_reference }}</p>
                    @if ($hasProof)
                        <a class="market-link mt-3 inline-flex items-center gap-1.5 text-sm" href="{{ URL::temporarySignedRoute('collection.proof', now()->addMinutes(10), $record) }}"><x-icon name="document" class="size-4" /> Télécharger le justificatif privé</a>
                    @endif
                </x-panel>
            @endif

            @if ($record->status === 'published' && $record->listing->owner_id === null)
                <x-panel :padding="'p-4'">
                    <p class="text-sm">Échéance de visibilité · {{ $record->listing->expires_at->timezone(config('marketplace.timezone'))->format('d/m/Y H:i') }}</p>
                    <form class="mt-3" method="post" action="{{ route('collection.availability', $record) }}">
                        @csrf
                        <x-button type="submit" class="w-full">Confirmer la disponibilité auprès du propriétaire</x-button>
                    </form>
                </x-panel>
            @endif
        </aside>
    </div>

    @if ($record->status === 'pending' && auth()->id() !== $record->collector_id)
        <x-panel class="mt-6" title="Confirmer l’autorisation et publier" description="Les éléments recueillis restent privés jusqu’à la validation.">
            <form method="post" enctype="multipart/form-data" action="{{ route('collection.publish', $record) }}" class="grid max-w-xl gap-4">
                @csrf
                <x-field name="proof_reference" label="Référence privée de la preuve vérifiée" required maxlength="500" />
                <label class="grid gap-1.5 text-sm font-semibold">Justificatif privé facultatif (PDF, JPEG ou PNG, 2 Mo maximum)
                    <input class="market-input py-2" type="file" name="proof_file" accept="application/pdf,image/jpeg,image/png">
                </label>
                <x-field name="agreed_on" label="Date de l’accord" type="date" required />
                <label class="grid gap-1.5 text-sm font-semibold">Canal de l’accord
                    <select name="channel" required class="market-input">
                        @foreach (['field' => 'En personne', 'call' => 'Appel', 'whatsapp' => 'WhatsApp', 'email' => 'E-mail', 'other' => 'Autre'] as $key => $label)
                            <option value="{{ $key }}" @selected(old('channel') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex items-start gap-2 text-sm"><input class="mt-0.5" type="checkbox" name="text_allowed" value="1" required> Le propriétaire autorise la publication du texte et des informations affichées.</label>
                @if ($record->listing->images->isNotEmpty())
                    <label class="flex items-start gap-2 text-sm"><input class="mt-0.5" type="checkbox" name="images_allowed" value="1" required> Le propriétaire autorise la publication de toutes les photos affichées.</label>
                @endif
                <x-button type="submit" class="justify-self-start">Confirmer l’autorisation et publier</x-button>
            </form>
        </x-panel>
    @endif

    @php($outcome = ['sale' => 'sold', 'rental' => 'rented'][$record->listing->transaction_type] ?? null)
    @if (($outcome && $record->status === 'published' && $record->listing->owner_id === null && $record->listing->status === 'published') || ! in_array($record->status, ['withdrawn', 'sold', 'rented'], true))
        <div class="mt-6 flex flex-wrap items-center gap-4">
            @if ($outcome && $record->status === 'published' && $record->listing->owner_id === null && $record->listing->status === 'published')
                <form method="post" action="{{ route('collection.close', $record) }}">
                    @csrf
                    <button class="market-chip" type="submit" name="outcome" value="{{ $outcome }}">
                        <x-icon name="check" class="size-4" />
                        {{ $outcome === 'sold' ? 'Marquer comme vendue' : 'Marquer comme louée' }}
                    </button>
                </form>
            @endif
            @if (! in_array($record->status, ['withdrawn', 'sold', 'rented'], true))
                <form method="post" action="{{ route('collection.withdraw', $record) }}">
                    @csrf
                    <button class="text-sm font-semibold text-red-800 underline" type="submit">Retirer l’annonce</button>
                </form>
            @endif
        </div>
    @endif

    @if (in_array($record->status, ['sold', 'rented'], true))
        <p class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-950">{{ $record->status === 'sold' ? 'Annonce vendue' : 'Annonce louée' }}</p>
    @endif
</x-layout>
