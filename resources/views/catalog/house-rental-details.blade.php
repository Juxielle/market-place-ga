@if ($listing->rental_details)
    @php
        $groupIcons = [
            'Logement' => 'home',
            'Accès et équipements' => 'key',
            'Eau' => 'droplet',
            'Électricité' => 'bolt',
            'Coûts et modalités' => 'cash',
        ];
    @endphp
    <section id="house-rental-details" aria-labelledby="house-rental-title" class="scroll-mt-24 rounded-3xl border border-market-line bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="market-eyebrow">Location</p>
                <h2 id="house-rental-title" class="mt-1 text-xl font-bold sm:text-2xl">Détails de la location</h2>
            </div>
            <p class="rounded-full bg-market-paper px-3 py-1.5 text-xs font-semibold text-market-muted">Loyer mensuel · FCFA</p>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-2 lg:grid-cols-3">
            @foreach (\App\Models\HouseRental::GROUPS as $group => $fields)
                @php($filled = array_intersect_key($fields, $listing->rental_details))
                @if ($filled)
                    <section class="min-w-0 rounded-2xl border border-market-line bg-market-paper/60 p-4">
                        <h3 class="flex items-center gap-2 text-sm font-bold">
                            <span class="grid size-8 place-items-center rounded-lg bg-white text-market-green shadow-sm"><x-icon :name="$groupIcons[$group] ?? 'check'" class="size-4" /></span>
                            {{ $group }}
                        </h3>
                        <dl class="mt-2 divide-y divide-market-line text-sm">
                            @foreach ($filled as $key => [$label, $type])
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-2 py-1.5">
                                    <dt class="break-words text-market-muted">{{ $label }}</dt>
                                    <dd class="break-words text-right font-semibold">{{ \App\Models\HouseRental::displayValue($key, $listing->rental_details[$key], $type) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif
            @endforeach
        </div>
    </section>
@endif
