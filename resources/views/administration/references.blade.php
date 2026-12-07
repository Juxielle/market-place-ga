<x-layout title="Référentiels">
    <h1 class="text-3xl font-semibold">Référentiels</h1>
    <nav class="my-4 flex gap-4">
        @foreach (['categories' => 'Catégories', 'locations' => 'Communes et quartiers', 'attributes' => 'Attributs'] as $key => $label)
            <a class="underline" href="{{ route('references.index', $key) }}">{{ $label }}</a>
        @endforeach
    </nav>
    @include('moderation.errors')
    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <ul class="divide-y">
                @foreach ($records as $record)
                    <li class="py-2"><a class="underline" href="{{ route('references.index', [$kind, $record->id]) }}">{{ $record->name ?? $record->label }}</a>
                        <span class="text-sm">· {{ $record->id }} @if ($kind !== 'attributes' && ! $record->active) · Désactivé @endif</span></li>
                @endforeach
            </ul>
            {{ $records->links() }}
        </div>
        <form class="grid content-start gap-3" method="post" action="{{ route('references.save', array_filter([$kind, $entry->id])) }}">
            @csrf
            <h2 class="text-xl font-semibold">{{ $entry->exists ? 'Modifier' : 'Ajouter' }}</h2>
            @if (! $entry->exists)
                <label class="grid gap-1">{{ $kind === 'attributes' ? 'Sous-catégorie' : 'Parent (facultatif)' }}
                    <select class="rounded border p-2" name="{{ $kind === 'attributes' ? 'category_id' : 'parent_id' }}" @required($kind === 'attributes')>
                        <option value="">Choisir</option>
                        @foreach ($parents as $parent)<option value="{{ $parent->id }}" @selected(old($kind === 'attributes' ? 'category_id' : 'parent_id') == $parent->id)>{{ $parent->name }}</option>@endforeach
                    </select>
                </label>
            @endif
            @if ($kind === 'attributes')
                <x-field name="label" label="Libellé" :value="$entry->label" required maxlength="100" />
                <x-field name="code" label="Code de l’attribut" :value="$entry->code" required maxlength="60" />
                <label class="grid gap-1">Type
                    <select class="rounded border p-2" name="type">
                        @foreach (['text' => 'Texte', 'integer' => 'Entier', 'choice' => 'Choix'] as $type => $label)
                            <option value="{{ $type }}" @selected(old('type', $entry->type) === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1">Choix, un par ligne <textarea class="rounded border p-2" name="options" rows="3">{{ old('options', implode(PHP_EOL, $entry->options ?? [])) }}</textarea></label>
                <input type="hidden" name="required" value="0"><label><input type="checkbox" name="required" value="1" @checked(old('required', $entry->required))> Obligatoire</label>
            @else
                <x-field name="name" label="Nom" :value="$entry->name" required maxlength="100" />
                <x-field name="slug" label="Identifiant URL" :value="$entry->slug" required maxlength="100" />
                <input type="hidden" name="active" value="0"><label><input type="checkbox" name="active" value="1" @checked(old('active', $entry->active ?? true))> Actif</label>
            @endif
            <x-button type="submit">Enregistrer</x-button>
        </form>
    </div>
</x-layout>
