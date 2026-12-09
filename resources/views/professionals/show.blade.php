<x-layout :title="$profile->name" :canonical="route('professionals.show', $profile->reference)"
    :description="\Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($profile->description ?? ''), 155)"
    :social-image="$profile->logo_path ? route('professionals.logo', $profile->reference) : null" :noindex="request()->has('page')">
    <a class="underline" href="{{ route('professionals.index') }}">Professionnels</a>
    @if ($profile->logo_path)
        <img class="mt-4 h-24 w-24 rounded-lg object-contain" src="{{ route('professionals.logo', $profile->reference) }}" alt="Logo de {{ $profile->name }}">
    @endif
    <h1 class="mt-4 text-3xl font-semibold">{{ $profile->name }}</h1>
    <p class="mt-2 text-sm">Zone d’intervention · {{ $profile->location->name }} @if ($profile->verified_at) · Professionnel vérifié @endif</p>
    @if ($premium)<p class="mt-2 text-sm font-semibold">Vitrine premium</p>@endif
    <p class="mt-4 whitespace-pre-wrap break-words">{{ $profile->description }}</p>
    @if ($profile->public_email)
        <a class="mt-4 inline-block underline" href="mailto:{{ $profile->public_email }}">{{ $profile->public_email }}</a>
    @endif
    @if (auth()->id() === $profile->user_id)
        <a class="mt-4 inline-block underline" href="{{ route('professionals.edit') }}">Modifier ma vitrine</a>
    @endif
    <h2 class="mt-8 text-xl font-semibold">Annonces</h2>
    <ul class="my-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($listings as $listing)
            <li class="rounded-lg border border-stone-200 p-4">
                <a class="font-semibold underline" href="{{ route('catalog.show', $listing->reference) }}">{{ $listing->title }}</a>
                <p>{{ $listing->priceLabel() }}</p>
            </li>
        @empty
            <li>Aucune annonce en cours.</li>
        @endforelse
    </ul>
    {{ $listings->links() }}
</x-layout>
