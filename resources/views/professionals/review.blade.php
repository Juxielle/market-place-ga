<x-layout title="Vérification des professionnels">
    <a class="underline" href="{{ route('backoffice') }}">Administration</a>
    <h1 class="mt-4 text-3xl font-semibold">Vérification des professionnels</h1>
    @if ($errors->any())
        <ul role="alert" class="my-4 list-inside list-disc text-red-800">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    @forelse ($profiles as $profile)
        <article class="my-4 rounded-lg border border-stone-200 p-4">
            <h2 class="font-semibold"><a class="underline" href="{{ route('professionals.show', $profile->reference) }}">{{ $profile->name }}</a></h2>
            <p>{{ $profile->location->name }} · {{ $profile->verified_at ? 'Vérifié' : 'À vérifier' }}</p>
            @if (auth()->id() !== $profile->user_id)
                <form method="post" class="mt-3 grid max-w-xl gap-3" action="{{ route('professionals.verify', $profile->reference) }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $profile->revision() }}">
                    <x-field name="reason" label="Référence ou motif de la décision" required minlength="5" maxlength="500" />
                    <x-button type="submit" name="decision" :value="$profile->verified_at ? 'revoke' : 'verify'">{{ $profile->verified_at ? 'Retirer le badge' : 'Confirmer la vérification' }}</x-button>
                </form>
            @endif
        </article>
    @empty
        <p class="mt-4">Aucune vitrine professionnelle.</p>
    @endforelse
    {{ $profiles->links() }}
</x-layout>
