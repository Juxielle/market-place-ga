<x-layout title="Gestion de la marketplace">
    <x-page-header eyebrow="Administration" title="Gestion de la marketplace" description="Supervisez les comptes, les annonces et les décisions de la plateforme.">
        <nav aria-label="Sections de gestion" class="flex flex-wrap gap-2">
            @foreach (['overview' => 'Tableau de bord', 'users' => 'Comptes', 'listings' => 'Annonces', 'audit' => 'Journal d’audit'] as $key => $label)
                <a @if ($section === $key) aria-current="page" @endif
                    @class(['market-chip shrink-0', 'market-chip-active' => $section === $key]) href="{{ route('administration.overview', ['section' => $key]) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </x-page-header>

    @include('moderation.errors')

    @if ($section === 'overview')
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-3">
            @foreach ($counts as $label => $count)
                @php
                    $normalized = mb_strtolower($label);
                    $icon = match (true) {
                        str_contains($normalized, 'annonce') => 'list',
                        str_contains($normalized, 'compte'), str_contains($normalized, 'utilisateur') => 'user',
                        str_contains($normalized, 'signalement'), str_contains($normalized, 'recours') => 'flag',
                        str_contains($normalized, 'professionnel') => 'briefcase',
                        str_contains($normalized, 'paiement') => 'cash',
                        default => 'chart',
                    };
                @endphp
                <x-stat-card :label="$label" :value="$count" :icon="$icon" />
            @endforeach
        </div>
    @else
        <x-panel>
            @if ($section === 'users' || $section === 'listings')
                <form class="mb-5 flex flex-wrap items-end gap-3" method="get" action="{{ route('administration.overview') }}">
                    <input type="hidden" name="section" value="{{ $section }}">
                    <div class="min-w-0 flex-1 sm:max-w-sm">
                        <x-field name="q" label="Rechercher" :value="$term" maxlength="120" />
                    </div>
                    <x-button type="submit"><x-icon name="search" class="size-4" /> Filtrer</x-button>
                </form>
            @endif

            <ul class="grid gap-3">
                @forelse ($records as $record)
                    <li class="break-words rounded-2xl border border-market-line bg-market-paper/40 p-4">
                        @if ($section === 'users')
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ $record->name }} · {{ $record->email }}</p>
                                    <p class="mt-1 text-sm text-market-muted">{{ $record->roles->pluck('code')->implode(', ') }} @if ($record->suspended_at) · <span class="font-semibold text-red-800">Suspendu</span> @endif</p>
                                </div>
                                <span class="grid size-9 place-items-center rounded-xl bg-white text-market-green"><x-icon name="user" class="size-4" /></span>
                            </div>
                            @if (auth()->id() !== $record->id && $record->roles->whereIn('code', ['admin', 'super-admin'])->isEmpty())
                                <form class="mt-3 flex flex-wrap items-end gap-2 border-t border-market-line pt-3" method="post" action="{{ route('administration.roles', $record) }}">
                                    @csrf
                                    <label class="grid gap-1 text-sm font-semibold">Rôle
                                        <select name="role" class="market-input py-2">
                                            @foreach ($assignable as $role)<option value="{{ $role }}">{{ ['seller' => 'Vendeur', 'professional' => 'Professionnel', 'collector' => 'Collecteur', 'moderator' => 'Modérateur'][$role] }}</option>@endforeach
                                        </select>
                                    </label>
                                    <x-button type="submit" name="operation" value="grant">Attribuer</x-button>
                                    <button type="submit" name="operation" value="revoke" class="min-h-11 px-2 text-sm font-semibold text-red-800 underline">Retirer</button>
                                </form>
                            @endif
                        @elseif ($section === 'listings')
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a class="font-semibold underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('administration.listing', $record->reference) }}">{{ $record->title }}</a>
                                    <p class="mt-1 text-sm text-market-muted">{{ $record->category->name }} · {{ $record->location->name }} · {{ $record->moderated_at ? 'Masquée par la modération' : \App\Models\Listing::STATUSES[$record->status] }}</p>
                                </div>
                                <span class="grid size-9 place-items-center rounded-xl bg-white text-market-green"><x-icon name="list" class="size-4" /></span>
                            </div>
                        @else
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ $record->action }} · {{ $record->actor }}</p>
                                    <p class="mt-1 text-sm text-market-muted">{{ $record->subject_type }} n° {{ $record->subject_id }} · {{ $record->created_at }}</p>
                                </div>
                                <span class="grid size-9 place-items-center rounded-xl bg-white text-market-green"><x-icon name="document" class="size-4" /></span>
                            </div>
                        @endif
                    </li>
                @empty
                    <li><x-empty-state title="Aucun résultat" description="Aucune entrée ne correspond à cette recherche." icon="search" /></li>
                @endforelse
            </ul>

            <div class="mt-5">{{ $records->links() }}</div>
        </x-panel>
    @endif
</x-layout>
