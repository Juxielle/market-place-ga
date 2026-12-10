@props(['href', 'title', 'description', 'icon' => 'arrow-right'])

<a href="{{ $href }}" class="group flex h-full items-start gap-4 rounded-2xl border border-market-line bg-white p-5 shadow-[0_1px_2px_#1728240a] transition hover:-translate-y-0.5 hover:border-market-green/40 hover:shadow-[0_14px_30px_-18px_#17282466] sm:p-6">
    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-market-paper text-market-green transition group-hover:bg-market-green group-hover:text-market-gold">
        <x-icon :name="$icon" class="size-5" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="block font-bold text-market-ink">{{ $title }}</span>
        <span class="mt-1.5 block text-sm leading-6 text-market-muted">{{ $description }}</span>
    </span>
    <span aria-hidden="true" class="mt-1 grid size-8 shrink-0 place-items-center rounded-full bg-market-paper text-market-green transition group-hover:bg-market-green group-hover:text-white">
        <x-icon name="arrow-right" class="size-4" />
    </span>
</a>
