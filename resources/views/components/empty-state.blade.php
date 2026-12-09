@props(['title', 'description', 'href' => null, 'action' => null])

<div {{ $attributes->class('rounded-2xl border border-dashed border-stone-300 bg-white p-6 text-center sm:p-10') }}>
    <h2 class="text-lg font-bold">{{ $title }}</h2>
    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-stone-600">{{ $description }}</p>
    @if ($href && $action)
        <a class="market-action mt-5" href="{{ $href }}">{{ $action }}</a>
    @endif
</div>
