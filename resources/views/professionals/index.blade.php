<x-layout title="Professionnels" :canonical="route('professionals.index', $profiles->currentPage() > 1 ? ['page' => $profiles->currentPage()] : [])"
    :noindex="$profiles->currentPage() > 1 && $profiles->isEmpty()" description="Trouvez les vitrines des professionnels au Gabon.">
    <header class="workspace-hero">
        <h1>Professionnels</h1>
        <p class="mt-2 text-white/80">Consultez les vitrines et les annonces des professionnels près de chez vous.</p>
    </header>

    <ul class="my-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($profiles as $profile)
            <li class="min-w-0">
                <a class="flex h-full items-start gap-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm hover:border-market-green" href="{{ route('professionals.show', $profile->reference) }}">
                    @if ($profile->logo_path)
                        <img src="{{ route('professionals.logo', $profile->reference) }}" alt="" width="56" height="56" loading="lazy" class="size-14 shrink-0 rounded-xl border border-stone-200 object-cover">
                    @else
                        <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-xl bg-market-paper font-bold text-market-green">{{ mb_strtoupper(mb_substr($profile->name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="break-words text-lg font-bold">{{ $profile->name }}</h2>
                        <p class="mt-1 text-sm text-stone-600">{{ $profile->location->name }}</p>
                        @if ($profile->verified_at)
                            <span class="mt-2 inline-block rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900">Professionnel vérifié</span>
                        @endif
                    </div>
                </a>
            </li>
        @empty
            <li class="col-span-full">
                <x-empty-state title="Aucune vitrine professionnelle" description="En attendant les premières vitrines, vous pouvez consulter les annonces publiées." :href="route('catalog.index')" action="Voir les annonces" />
            </li>
        @endforelse
    </ul>
    {{ $profiles->links() }}
</x-layout>
