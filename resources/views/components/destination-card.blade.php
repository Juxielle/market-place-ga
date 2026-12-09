@props(['href', 'title', 'description'])

<a href="{{ $href }}" class="group flex h-full items-start justify-between gap-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-market-green hover:shadow-md sm:p-6">
    <div>
        <h2 class="font-bold text-market-ink">{{ $title }}</h2>
        <p class="mt-1.5 text-sm leading-6 text-stone-600">{{ $description }}</p>
    </div>
    <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-market-paper text-market-green group-hover:bg-market-green group-hover:text-white">→</span>
</a>
