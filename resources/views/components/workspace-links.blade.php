@props(['links'])

@foreach ($links as [$route, $label, $pattern, $ability, $parameter, $icon])
    @php($active = request()->routeIs(...(array) $pattern))
    <a href="{{ route($route, $parameter ?? []) }}" @if ($active) aria-current="page" @endif
        @class([
            'flex shrink-0 items-center gap-2.5 whitespace-nowrap rounded-xl px-3 py-2.5 text-sm font-semibold transition',
            'bg-market-green text-white shadow-sm' => $active,
            'text-stone-700 hover:bg-market-paper hover:text-market-green' => ! $active,
        ])>
        <x-icon :name="$icon" @class(['size-4 shrink-0', 'text-market-gold' => $active, 'text-market-muted' => ! $active]) />
        {{ $label }}
    </a>
@endforeach
