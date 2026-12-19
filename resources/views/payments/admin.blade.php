<x-layout title="Monétisation">
    <x-breadcrumb :items="[
        ['label' => 'Administration', 'url' => route('backoffice')],
        ['label' => 'Monétisation'],
    ]" />

    <x-page-header eyebrow="Administration" title="Monétisation" description="Gérez les offres, les campagnes publicitaires et les paiements de la plateforme.">
        <nav aria-label="Sections de monétisation" class="flex flex-wrap gap-2">
            @foreach (['plans' => 'Offres', 'campaigns' => 'Publicités', 'payments' => 'Paiements'] as $key => $label)
                <a @if ($section === $key) aria-current="page" @endif
                    @class(['market-chip shrink-0', 'market-chip-active' => $section === $key]) href="{{ route('monetization.index', ['section' => $key]) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </x-page-header>

    @include('moderation.errors')

    @if ($section === 'payments')
        <div class="grid gap-4">
            @forelse ($records as $payment)
                <article class="market-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold break-all"><a class="underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('monetization.payment', $payment->reference) }}">{{ $payment->reference }} · {{ $payment->offer['name'] }}</a></p>
                            <p class="mt-1 text-sm text-market-muted">{{ $payment->amount }} {{ $payment->currency }} · {{ $payment->status === 'pending' && ! $payment->expires_at->isFuture() ? 'Expiré' : $payment->status }} · {{ $payment->event_count }} événement(s)</p>
                            @if ($payment->refunded_amount)<p class="mt-1 text-sm text-market-muted">Remboursé · {{ $payment->refunded_amount }} {{ $payment->currency }}</p>@endif
                        </div>
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-market-paper text-market-green"><x-icon name="cash" class="size-4" /></span>
                    </div>
                    @if ($sandbox && $payment->provider === 'sandbox' && in_array($payment->status, ['paid', 'partially_refunded', 'review']))
                        <form method="post" action="{{ route('monetization.refund', $payment->reference) }}" class="mt-4 market-fields max-w-2xl border-t border-market-line pt-4">
                            @csrf
                            <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <x-field name="amount" label="Montant du remboursement" type="number" required min="1" :max="$payment->amount - $payment->refunded_amount" />
                            <x-field name="reason" label="Motif" required minlength="5" maxlength="500" />
                            <x-button type="submit" class="justify-self-start">Rembourser en sandbox</x-button>
                        </form>
                    @endif
                </article>
            @empty
                <x-empty-state title="Aucune transaction" description="Les paiements enregistrés apparaîtront ici." icon="cash" />
            @endforelse
        </div>
    @else
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_30rem] xl:items-start">
            <x-panel :title="$section === 'plans' ? 'Offres' : 'Campagnes publicitaires'" :padding="'p-0'">
                <ul class="divide-y divide-market-line">
                    @forelse ($records as $record)
                        <li class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                            <div class="min-w-0">
                                <a class="font-semibold underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('monetization.index', ['section' => $section, 'edit' => $record->id]) }}">{{ $record->name ?? $record->title }}</a>
                                @if ($section === 'campaigns')<p class="mt-1 text-sm text-market-muted">{{ $record->impressions }} affichage(s) · {{ $record->clicks }} clic(s)</p>
                                @else <p class="mt-1 text-sm text-market-muted">{{ $record->price }} {{ $record->currency }} · {{ $record->duration_days }} jours</p>@endif
                                @unless ($record->active)<p class="mt-1 text-xs font-semibold text-stone-500">Désactivé</p>@endunless
                            </div>
                            <a class="market-chip shrink-0" href="{{ route('monetization.index', ['section' => $section, 'edit' => $record->id]) }}">Modifier</a>
                        </li>
                    @empty
                        <li class="px-5 py-6"><x-empty-state title="Aucune entrée" description="Créez une première entrée avec le formulaire." icon="tag" /></li>
                    @endforelse
                </ul>
            </x-panel>

            <x-panel class="order-first xl:order-none" :title="$entry->exists ? 'Modifier' : 'Ajouter'">
                <form method="post" class="market-fields" action="{{ route($section === 'plans' ? 'monetization.plan' : 'monetization.campaign', $entry->id ? [$entry->id] : []) }}">
                    @csrf
                    @if ($entry->exists)<a class="market-link text-sm" href="{{ route('monetization.index', ['section' => $section]) }}">Créer une nouvelle entrée</a>@endif
                    @if ($section === 'plans')
                        <x-field name="name" label="Nom" :value="$entry->name" required maxlength="100" />
                        <x-field name="code" label="Code" :value="$entry->code" required maxlength="60" />
                        <label class="grid gap-1.5 text-sm font-semibold">Type
                            <select name="kind" class="market-input">
                                <option value="promotion" @selected(old('kind', $entry->kind) === 'promotion')>Promotion</option>
                                <option value="subscription" @selected(old('kind', $entry->kind) === 'subscription')>Abonnement</option>
                            </select>
                        </label>
                        <x-field type="number" name="price" label="Prix (FCFA)" :value="$entry->price" required min="1" />
                        <x-field type="number" name="duration_days" label="Durée (jours)" :value="$entry->duration_days" required min="1" max="366" />
                        <x-field type="number" name="quota" label="Quota annoncé" :value="$entry->quota" min="1" />
                        <label class="field-wide grid gap-1.5 text-sm font-semibold">Avantages <textarea class="market-input" name="benefits" maxlength="3000" rows="3">{{ old('benefits', $entry->benefits) }}</textarea></label>
                    @else
                        <x-field name="advertiser" label="Annonceur" :value="$entry->advertiser" required maxlength="120" />
                        <x-field name="title" label="Titre public" :value="$entry->title" required maxlength="120" />
                        <x-field wide name="destination" label="Page de destination HTTPS" type="url" :value="$entry->destination" required maxlength="500" />
                        <x-field name="starts_at" label="Début (heure du Gabon)" type="datetime-local" :value="$entry->starts_at?->timezone(config('marketplace.timezone'))->format('Y-m-d\TH:i')" required />
                        <x-field name="ends_at" label="Fin (heure du Gabon)" type="datetime-local" :value="$entry->ends_at?->timezone(config('marketplace.timezone'))->format('Y-m-d\TH:i')" required />
                    @endif
                    <input type="hidden" name="active" value="0">
                    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="active" value="1" @checked(old('active', $entry->active ?? ($section === 'plans')))> Actif</label>
                    <x-button type="submit" class="justify-self-start">Enregistrer</x-button>
                </form>
            </x-panel>
        </div>
    @endif

    @if ($records->hasPages())
        <div class="mt-6">{{ $records->links() }}</div>
    @endif
</x-layout>
