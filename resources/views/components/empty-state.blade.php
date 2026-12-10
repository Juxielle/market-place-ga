@props(['title', 'description', 'href' => null, 'action' => null, 'icon' => 'sparkles'])

<div {{ $attributes->class('rounded-2xl border border-dashed border-market-line bg-white p-6 text-center sm:p-10') }}>
    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-market-paper text-market-green">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <h2 class="mt-4 text-lg font-bold tracking-tight text-market-ink">{{ $title }}</h2>
    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-market-muted">{{ $description }}</p>
    @if ($href && $action)
        <a class="market-action mt-5" href="{{ $href }}">{{ $action }}</a>
    @endif
</div>
