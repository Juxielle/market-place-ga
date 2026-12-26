@if ($detailGroups)
    @php
        $sections = ['' => []];
        $factCount = 0;
        foreach ($detailGroups as $group => $fields) {
            foreach ($fields as $key => [$label, $type, $value]) {
                if ($key === 'price' && ! ($review ?? false)) {
                    continue;
                }
                $heading = match (true) {
                    in_array($group, ['Eau', 'Électricité'], true) => $group,
                    $profile === 'land' && in_array($key, ['water', 'electricity'], true) => 'Eau et électricité',
                    default => '',
                };
                $sections[$heading][] = [$key, $label, $type, $value];
                $factCount++;
            }
        }
        $sections[''] = collect($sections[''])->sortBy(fn ($row) => blank($row[3]));
        $houseRental = $profile === 'house';
    @endphp
    <section id="{{ $houseRental ? 'house-rental-details' : 'listing-details' }}" aria-labelledby="listing-details-title"
        class="scroll-mt-20" x-data="{ expanded: true }">
        <div class="flex items-center justify-between gap-2">
            <h2 id="listing-details-title" class="flex items-center gap-2 font-bold tracking-tight"><x-icon name="grid" class="size-4 text-market-green" /> {{ $houseRental ? 'Détails de la location' : 'Caractéristiques' }}</h2>
            @if ($factCount > 4)
                <button type="button" class="shrink-0 rounded-lg px-1 py-1 text-xs font-semibold text-emerald-800 hover:underline" @click="expanded = !expanded"
                    :aria-expanded="expanded" aria-controls="listing-facts" x-cloak
                    x-text="expanded ? 'Réduire' : 'Tout voir ({{ $factCount }})'"></button>
            @endif
        </div>
        <div id="listing-facts" class="offer-facts" :class="{ 'is-expanded': expanded }">
            @foreach ($sections as $heading => $facts)
                <div @if ($heading) x-show="expanded" class="mt-3" @endif>
                    @if ($heading)
                        <h3 class="text-sm font-semibold text-emerald-800">{{ $heading }}</h3>
                    @endif
                    <dl class="mt-1 grid min-w-0 grid-cols-2 gap-1.5 text-sm md:mt-2 md:gap-2">
                        @foreach ($facts as [$key, $label, $type, $value])
                            <div class="flex min-w-0 flex-wrap content-center items-baseline justify-between gap-x-2 rounded-lg bg-white px-2 py-0.5 break-words sm:py-1 md:bg-[#f6f7f5] md:px-2.5 md:py-1.5" @if ($loop->index >= 4) x-show="expanded" @endif>
                                <dt class="min-w-0 max-w-full text-xs text-market-muted">{{ $label }}</dt>
                                <dd class="min-w-0 max-w-full font-semibold">
                                    @if (blank($value))
                                        <span class="font-normal text-market-muted">Non renseigné</span>
                                    @elseif (is_array($value))
                                        {{ implode(', ', $value) }}
                                    @else
                                        {{ \App\Models\HouseRental::displayValue($key, $value, $type) }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endforeach
        </div>
    </section>
@endif
