<x-layout title="Professionnels">
    <h1 class="text-3xl font-semibold">Professionnels</h1>
    <ul class="my-5 grid gap-3 sm:grid-cols-2">
        @forelse ($profiles as $profile)
            <li class="rounded-lg border border-stone-200 p-4">
                <a class="text-lg font-semibold underline" href="{{ route('professionals.show', $profile->reference) }}">{{ $profile->name }}</a>
                <p class="text-sm">{{ $profile->location->name }} @if ($profile->verified_at) · Professionnel vérifié @endif</p>
            </li>
        @empty
            <li>Aucune vitrine professionnelle pour le moment.</li>
        @endforelse
    </ul>
    {{ $profiles->links() }}
</x-layout>
