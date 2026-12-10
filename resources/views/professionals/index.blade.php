<x-layout title="Professionnels" :canonical="route('professionals.index', $profiles->currentPage() > 1 ? ['page' => $profiles->currentPage()] : [])"
    :noindex="$profiles->currentPage() > 1 && $profiles->isEmpty()" description="Trouvez les vitrines des professionnels au Gabon : artisans, services et commerces près de chez vous.">
    <header class="overflow-hidden rounded-[2rem] bg-market-green px-6 py-8 text-white sm:px-10 sm:py-11">
        <p class="market-eyebrow text-market-gold">Annuaire local</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Professionnels</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-emerald-50/85">Consultez les vitrines, la zone d’intervention et les annonces des professionnels vérifiés près de chez vous.</p>
        <div class="mt-5 flex flex-wrap gap-2 text-sm">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5"><x-icon name="badge-check" class="size-4 text-market-gold" /> Badge vérifié</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5"><x-icon name="map-pin" class="size-4 text-market-gold" /> Zone d’intervention</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5"><x-icon name="grid" class="size-4 text-market-gold" /> Annonces regroupées</span>
        </div>
    </header>

    <ul class="my-7 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($profiles as $profile)
            <li class="min-w-0">
                <a class="group flex h-full items-start gap-4 rounded-3xl border border-market-line bg-white p-5 transition hover:-translate-y-0.5 hover:border-market-green/40 hover:shadow-md" href="{{ route('professionals.show', $profile->reference) }}">
                    @if ($profile->logo_path)
                        <img src="{{ route('professionals.logo', $profile->reference) }}" alt="" width="56" height="56" loading="lazy" class="size-14 shrink-0 rounded-2xl border border-market-line object-cover">
                    @else
                        <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-2xl bg-market-sand text-lg font-bold text-market-green">{{ mb_strtoupper(mb_substr($profile->name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="break-words text-lg leading-tight font-bold">{{ $profile->name }}</h2>
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-market-muted"><x-icon name="map-pin" class="size-3.5" /> {{ $profile->location->name }}</p>
                        @if ($profile->verified_at)
                            <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900"><x-icon name="badge-check" class="size-3.5" /> Professionnel vérifié</span>
                        @endif
                    </div>
                    <x-icon name="arrow-right" class="mt-1 size-4 shrink-0 text-market-muted transition group-hover:translate-x-0.5 group-hover:text-market-green" />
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
