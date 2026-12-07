<x-layout title="Monétisation">
    <h1 class="text-3xl font-semibold">Monétisation</h1>
    <nav class="my-4 flex gap-4">
        @foreach (['plans' => 'Offres', 'campaigns' => 'Publicités', 'payments' => 'Paiements'] as $key => $label)
            <a class="underline" href="{{ route('monetization.index', ['section' => $key]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    @include('moderation.errors')
    @if ($section === 'payments')
        <ul class="divide-y">
            @forelse ($records as $payment)
                <li class="py-4">
                    <p class="font-semibold break-all"><a class="underline" href="{{ route('monetization.payment', $payment->reference) }}">{{ $payment->reference }} · {{ $payment->offer['name'] }}</a></p>
                    <p>{{ $payment->amount }} {{ $payment->currency }} · {{ $payment->status === 'pending' && ! $payment->expires_at->isFuture() ? 'Expiré' : $payment->status }} · {{ $payment->event_count }} événement(s)</p>
                    @if ($payment->refunded_amount)<p>Remboursé · {{ $payment->refunded_amount }} {{ $payment->currency }}</p>@endif
                    @if ($sandbox && $payment->provider === 'sandbox' && in_array($payment->status, ['paid', 'partially_refunded', 'review']))
                        <form method="post" action="{{ route('monetization.refund', $payment->reference) }}" class="mt-3 grid max-w-lg gap-2">
                            @csrf
                            <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <x-field name="amount" label="Montant du remboursement" type="number" required min="1" :max="$payment->amount - $payment->refunded_amount" />
                            <x-field name="reason" label="Motif" required minlength="5" maxlength="500" />
                            <x-button type="submit">Rembourser en sandbox</x-button>
                        </form>
                    @endif
                </li>
            @empty
                <li>Aucune transaction.</li>
            @endforelse
        </ul>
    @else
        <div class="grid gap-6 sm:grid-cols-2">
            <ul class="divide-y">
                @forelse ($records as $record)
                    <li class="py-3">
                        <a class="font-semibold underline" href="{{ route('monetization.index', ['section' => $section, 'edit' => $record->id]) }}">{{ $record->name ?? $record->title }}</a>
                        @if ($section === 'campaigns')<p>{{ $record->impressions }} affichage(s) · {{ $record->clicks }} clic(s)</p>
                        @else <p>{{ $record->price }} {{ $record->currency }} · {{ $record->duration_days }} jours</p>@endif
                        @unless ($record->active)<p>Désactivé</p>@endunless
                    </li>
                @empty
                    <li>Aucune entrée.</li>
                @endforelse
            </ul>
            <form method="post" class="grid content-start gap-3" action="{{ route($section === 'plans' ? 'monetization.plan' : 'monetization.campaign', $entry->id ? [$entry->id] : []) }}">
                @csrf
                <h2 class="text-xl font-semibold">{{ $entry->exists ? 'Modifier' : 'Ajouter' }}</h2>
                @if ($entry->exists)<a class="underline" href="{{ route('monetization.index', ['section' => $section]) }}">Créer une nouvelle entrée</a>@endif
                @if ($section === 'plans')
                    <x-field name="name" label="Nom" :value="$entry->name" required maxlength="100" />
                    <x-field name="code" label="Code" :value="$entry->code" required maxlength="60" />
                    <label class="grid gap-1">Type
                        <select name="kind" class="rounded border p-2">
                            <option value="promotion" @selected(old('kind', $entry->kind) === 'promotion')>Promotion</option>
                            <option value="subscription" @selected(old('kind', $entry->kind) === 'subscription')>Abonnement</option>
                        </select>
                    </label>
                    <x-field type="number" name="price" label="Prix (FCFA)" :value="$entry->price" required min="1" />
                    <x-field type="number" name="duration_days" label="Durée (jours)" :value="$entry->duration_days" required min="1" max="366" />
                    <x-field type="number" name="quota" label="Quota annoncé" :value="$entry->quota" min="1" />
                    <label class="grid gap-1">Avantages <textarea class="rounded border p-2" name="benefits" maxlength="3000">{{ old('benefits', $entry->benefits) }}</textarea></label>
                @else
                    <x-field name="advertiser" label="Annonceur" :value="$entry->advertiser" required maxlength="120" />
                    <x-field name="title" label="Titre public" :value="$entry->title" required maxlength="120" />
                    <x-field name="destination" label="Page de destination HTTPS" type="url" :value="$entry->destination" required maxlength="500" />
                    <x-field name="starts_at" label="Début (heure du Gabon)" type="datetime-local" :value="$entry->starts_at?->timezone(config('marketplace.timezone'))->format('Y-m-d\TH:i')" required />
                    <x-field name="ends_at" label="Fin (heure du Gabon)" type="datetime-local" :value="$entry->ends_at?->timezone(config('marketplace.timezone'))->format('Y-m-d\TH:i')" required />
                @endif
                <input type="hidden" name="active" value="0"><label><input type="checkbox" name="active" value="1" @checked(old('active', $entry->active ?? ($section === 'plans')))> Actif</label>
                <x-button type="submit">Enregistrer</x-button>
            </form>
        </div>
    @endif
    {{ $records->links() }}
</x-layout>
