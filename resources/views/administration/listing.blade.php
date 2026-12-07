<x-layout title="Contrôle d’une annonce">
    <a class="underline" href="{{ route('administration.overview', ['section' => 'listings']) }}">Liste des annonces</a>
    <h1 class="mt-4 text-3xl font-semibold">{{ $listing->title }}</h1>
    <p>{{ $listing->category->name }} · {{ $listing->location->name }} · {{ $listing->priceLabel() }}</p>
    <p class="my-4 whitespace-pre-wrap break-words">{{ $listing->description }}</p>
    <dl class="my-3">
        @foreach ($listing->values as $value)
            <dt class="font-semibold">{{ $value->definition->label }}</dt><dd>{{ $value->value }}</dd>
        @endforeach
    </dl>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($listing->images as $image)
            <img class="w-full rounded-lg" src="{{ route('administration.image', [$listing->reference, $image->reference]) }}" alt="Photo {{ $loop->iteration }}">
        @endforeach
    </div>
    <a class="mt-4 inline-block underline" href="{{ route('content-moderation.index') }}">Voir les signalements</a>
</x-layout>
