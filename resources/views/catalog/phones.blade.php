<dl aria-label="Téléphones" class="grid gap-2 text-xs tabular-nums xl:text-sm">
    @foreach ($demoContacts ?: $rentalPhones as $key => $number)
        <div class="flex items-baseline justify-between gap-1 whitespace-nowrap">
            <dt class="text-xs text-market-muted">{{ $demoContacts ? $key : 'Téléphone '.substr($key, -1) }}</dt>
            <dd class="font-semibold">
                @if ($demoContacts)
                    {{ $number }}
                @else
                    <a class="text-market-green hover:underline" href="tel:{{ $number }}">{{ $number }}</a>
                @endif
            </dd>
        </div>
    @endforeach
</dl>
