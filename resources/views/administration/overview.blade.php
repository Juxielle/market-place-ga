<x-layout title="Gestion de la marketplace">
    <h1 class="text-3xl font-semibold">Gestion de la marketplace</h1>
    <nav aria-label="Sections de gestion" class="my-5 flex flex-wrap gap-2">
        @foreach (['overview' => 'Tableau de bord', 'users' => 'Comptes', 'listings' => 'Annonces', 'audit' => 'Journal d’audit'] as $key => $label)
            <a @if ($section === $key) aria-current="page" @endif @class(['rounded-lg border border-stone-200 px-3 py-2 text-sm font-semibold', 'bg-market-green text-white' => $section === $key, 'bg-white hover:border-market-green' => $section !== $key]) href="{{ route('administration.overview', ['section' => $key]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    @include('moderation.errors')
    @if ($section === 'overview')
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach ($counts as $label => $count)
                <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm"><dt>{{ $label }}</dt><dd class="text-xl font-semibold">{{ $count }}</dd></div>
            @endforeach
        </dl>
    @else
        @if ($section === 'users' || $section === 'listings')
            <form class="my-5 flex flex-wrap items-end gap-3" method="get" action="{{ route('administration.overview') }}">
                <input type="hidden" name="section" value="{{ $section }}">
                <x-field name="q" label="Rechercher" :value="$term" maxlength="120" />
                <x-button type="submit">Filtrer</x-button>
            </form>
        @endif
        <ul class="mb-5 grid gap-3">
            @forelse ($records as $record)
                <li class="break-words rounded-xl border border-stone-200 bg-white p-4">
                    @if ($section === 'users')
                        <p class="font-semibold">{{ $record->name }} · {{ $record->email }}</p>
                        <p>{{ $record->roles->pluck('code')->implode(', ') }} @if ($record->suspended_at) · Suspendu @endif</p>
                        @if (auth()->id() !== $record->id && $record->roles->whereIn('code', ['admin', 'super-admin'])->isEmpty())
                            <form class="mt-2 flex flex-wrap items-center gap-2" method="post" action="{{ route('administration.roles', $record) }}">
                                @csrf
                                <label>Rôle <select name="role" class="rounded border p-2">
                                    @foreach ($assignable as $role)<option value="{{ $role }}">{{ ['seller' => 'Vendeur', 'professional' => 'Professionnel', 'collector' => 'Collecteur', 'moderator' => 'Modérateur'][$role] }}</option>@endforeach
                                </select></label>
                                <x-button type="submit" name="operation" value="grant">Attribuer</x-button>
                                <button type="submit" name="operation" value="revoke" class="underline">Retirer</button>
                            </form>
                        @endif
                    @elseif ($section === 'listings')
                        <a class="font-semibold underline" href="{{ route('administration.listing', $record->reference) }}">{{ $record->title }}</a>
                        <p>{{ $record->category->name }} · {{ $record->location->name }} · {{ $record->moderated_at ? 'Masquée par la modération' : \App\Models\Listing::STATUSES[$record->status] }}</p>
                    @else
                        <p class="font-semibold">{{ $record->action }} · {{ $record->actor }}</p>
                        <p>{{ $record->subject_type }} n° {{ $record->subject_id }} · {{ $record->created_at }}</p>
                    @endif
                </li>
            @empty
                <li>Aucun résultat.</li>
            @endforelse
        </ul>
        {{ $records->links() }}
    @endif
</x-layout>
