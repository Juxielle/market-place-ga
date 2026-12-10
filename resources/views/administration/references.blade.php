<x-layout title="Référentiels">
    <x-page-header eyebrow="Administration" title="Référentiels" description="Gérez les catégories, les attributs et le découpage géographique du catalogue.">
        <nav aria-label="Sections des référentiels" class="flex flex-wrap gap-2">
            @foreach (['categories' => 'Catégories', 'locations' => 'Communes et quartiers', 'attributes' => 'Attributs'] as $key => $label)
                <a @if ($kind === $key) aria-current="page" @endif
                    @class(['market-chip shrink-0', 'market-chip-active' => $kind === $key]) href="{{ route('references.index', $key) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </x-page-header>

    @include('moderation.errors')

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start">
        <x-panel title="Entrées existantes" :padding="'p-0'">
            <ul class="divide-y divide-market-line">
                @forelse ($records as $record)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                        <div class="min-w-0">
                            <a class="font-semibold underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('references.index', [$kind, $record->id]) }}">{{ $record->name ?? $record->label }}</a>
                            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-market-muted">
                                <span class="rounded-full bg-market-paper px-2 py-0.5 font-semibold">N° {{ $record->id }}</span>
                                @if ($kind !== 'attributes' && ! $record->active)
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 font-semibold text-stone-600">Désactivé</span>
                                @endif
                            </p>
                        </div>
                        <a href="{{ route('references.index', [$kind, $record->id]) }}" class="market-chip shrink-0">Modifier</a>
                    </li>
                @empty
                    <li class="px-5 py-6"><x-empty-state title="Aucune entrée" description="Ajoutez une première entrée avec le formulaire." icon="list" /></li>
                @endforelse
            </ul>
            @if ($records->hasPages())
                <div class="border-t border-market-line px-5 py-4">{{ $records->links() }}</div>
            @endif
        </x-panel>

        <x-panel :title="$entry->exists ? 'Modifier l’entrée' : 'Ajouter une entrée'" description="Les champs marqués obligatoires sont contrôlés à l’enregistrement.">
            <form class="grid gap-4" method="post" action="{{ route('references.save', array_filter([$kind, $entry->id])) }}">
                @csrf
                @if (! $entry->exists)
                    <label class="grid gap-1.5 text-sm font-semibold">{{ $kind === 'attributes' ? 'Sous-catégorie' : 'Parent (facultatif)' }}
                        <select class="market-input" name="{{ $kind === 'attributes' ? 'category_id' : 'parent_id' }}" @required($kind === 'attributes')>
                            <option value="">Choisir</option>
                            @foreach ($parents as $parent)<option value="{{ $parent->id }}" @selected(old($kind === 'attributes' ? 'category_id' : 'parent_id') == $parent->id)>{{ $parent->name }}</option>@endforeach
                        </select>
                    </label>
                @endif

                @if ($kind === 'attributes')
                    <x-field name="label" label="Libellé" :value="$entry->label" required maxlength="100" />
                    <x-field name="code" label="Code de l’attribut" :value="$entry->code" required maxlength="60" />
                    <label class="grid gap-1.5 text-sm font-semibold">Type
                        <select class="market-input" name="type">
                            @foreach (['text' => 'Texte', 'integer' => 'Entier', 'choice' => 'Choix'] as $type => $label)
                                <option value="{{ $type }}" @selected(old('type', $entry->type) === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold">Choix, un par ligne
                        <textarea class="market-input" name="options" rows="3">{{ old('options', implode(PHP_EOL, $entry->options ?? [])) }}</textarea>
                    </label>
                    <input type="hidden" name="required" value="0">
                    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="required" value="1" @checked(old('required', $entry->required))> Obligatoire</label>
                @else
                    <x-field name="name" label="Nom" :value="$entry->name" required maxlength="100" />
                    <x-field name="slug" label="Identifiant URL" :value="$entry->slug" required maxlength="100" />
                    <input type="hidden" name="active" value="0">
                    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="active" value="1" @checked(old('active', $entry->active ?? true))> Actif</label>
                @endif

                <x-button type="submit" class="justify-self-start">Enregistrer</x-button>
            </form>
        </x-panel>
    </div>
</x-layout>
