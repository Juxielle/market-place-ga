<x-layout title="Vérification des professionnels">
    <x-breadcrumb :items="[
        ['label' => 'Administration', 'url' => route('backoffice')],
        ['label' => 'Vérification des professionnels'],
    ]" />

    <x-page-header eyebrow="Administration" title="Vérification des professionnels" description="Examinez les vitrines et accordez ou retirez le badge de vérification." />

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4">
        @forelse ($profiles as $profile)
            <article class="market-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-market-paper text-market-green"><x-icon name="briefcase" class="size-5" /></span>
                        <div class="min-w-0">
                            <h2 class="font-bold"><a class="underline decoration-market-green/30 underline-offset-4 hover:decoration-market-green" href="{{ route('professionals.show', $profile->reference) }}">{{ $profile->name }}</a></h2>
                            <p class="mt-1 text-sm text-market-muted">{{ $profile->location->name }}</p>
                        </div>
                    </div>
                    @if ($profile->verified_at)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-900"><x-icon name="badge-check" class="size-4" /> Vérifié</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900"><x-icon name="clock" class="size-4" /> À vérifier</span>
                    @endif
                </div>

                @if (auth()->id() !== $profile->user_id)
                    <form method="post" class="mt-4 grid max-w-xl gap-3 border-t border-market-line pt-4" action="{{ route('professionals.verify', $profile->reference) }}">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $profile->revision() }}">
                        <x-field name="reason" label="Référence ou motif de la décision" required minlength="5" maxlength="500" />
                        <x-button type="submit" name="decision" :value="$profile->verified_at ? 'revoke' : 'verify'" class="justify-self-start">{{ $profile->verified_at ? 'Retirer le badge' : 'Confirmer la vérification' }}</x-button>
                    </form>
                @endif
            </article>
        @empty
            <x-empty-state title="Aucune vitrine professionnelle" description="Les vitrines à examiner apparaîtront ici." icon="briefcase" />
        @endforelse
    </div>

    <div class="mt-6">{{ $profiles->links() }}</div>
</x-layout>
