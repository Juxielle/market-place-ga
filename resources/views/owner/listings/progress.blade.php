<nav data-progress hidden aria-label="Étapes de création" class="market-card scroll-mt-24 p-4 sm:p-5">
    <div class="flex items-center justify-between gap-3">
        <h2 tabindex="-1" aria-live="polite" class="font-bold text-market-green outline-none"></h2>
        <span data-count class="shrink-0 text-sm font-semibold text-market-muted"></span>
    </div>
    <ol class="mt-3 grid grid-cols-4 gap-2">
        @foreach (['Annonce', 'Lieu et prix', 'Détails', 'Photos'] as $label)
            <li>
                <button type="button" class="group w-full text-left text-xs font-semibold text-market-green disabled:cursor-default disabled:text-market-muted sm:text-sm">
                    <span class="mb-2 block h-1.5 rounded-full bg-market-green group-disabled:bg-market-line"></span>
                    {{ $label }}
                </button>
            </li>
        @endforeach
    </ol>
    @if ($errors->any())
        <p class="mt-3 text-sm text-market-muted">Si vous aviez ajouté des photos, sélectionnez-les à nouveau avant l’envoi.</p>
    @endif
</nav>
