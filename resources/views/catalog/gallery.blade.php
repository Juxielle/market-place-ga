@if ($cover)
    <section aria-label="Photos de l’annonce" class="offer-gallery min-w-0"
        x-data="{ photos: @js($photos), photo: 0, start: 0, move(step) { this.photo = (this.photo + step + this.photos.length) % this.photos.length; this.$nextTick(() => this.$refs.thumbs?.children[this.photo]?.scrollIntoView({ block: 'nearest', inline: 'nearest' })) } }"
        @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)">
        <div class="offer-photo relative w-full overflow-hidden rounded-2xl">
            <button type="button" @click="$refs.viewer.showModal()" aria-label="Ouvrir la galerie photo"
                class="group relative block h-full w-full cursor-zoom-in overflow-hidden rounded-2xl bg-stone-100 focus-visible:outline-offset-[-4px]">
                <img src="{{ $socialImage }}" :src="photos[photo]" alt="{{ $displayTitle }}"
                    class="h-full w-full object-cover motion-safe:transition-transform motion-safe:duration-500 group-hover:scale-[1.035]" fetchpriority="high" width="1200" height="900">
                <span class="absolute left-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-black/55 px-3 py-1.5 text-xs font-bold text-white backdrop-blur">
                    <x-icon name="photo" class="size-4" />
                    <span aria-live="polite" x-text="(photo + 1) + ' / ' + photos.length">1 / {{ $photos->count() }}</span>
                </span>
                <span class="absolute right-3 bottom-3 grid size-8 place-items-center rounded-full bg-black/55 text-white backdrop-blur">
                    <x-icon name="expand" class="size-4" />
                </span>
            </button>
            @if ($photos->count() > 1)
                @foreach ([-1 => 'précédente', 1 => 'suivante'] as $step => $direction)
                    <button type="button" @click="move({{ $step }})" aria-label="Photo {{ $direction }}"
                        class="absolute top-1/2 {{ $step < 0 ? 'left-2' : 'right-2' }} grid size-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-market-green shadow-sm transition hover:bg-white md:size-10">
                        <x-icon :name="$step < 0 ? 'chevron-left' : 'chevron-right'" class="size-5" />
                    </button>
                @endforeach
            @endif
        </div>
        @if ($photos->count() > 1)
            <div x-ref="thumbs" class="offer-thumbs flex gap-2 overflow-auto">
                @foreach ($listing->images as $image)
                    <button type="button" @click="photo = {{ $loop->index }}" aria-label="Afficher la photo {{ $loop->iteration }}"
                        :aria-pressed="photo === {{ $loop->index }}"
                        class="size-11 shrink-0 md:size-16 hover:border-market-green/40 overflow-hidden rounded-xl border-2 border-transparent p-0.5 aria-pressed:border-market-green">
                        <img src="{{ route('catalog.photo', [$listing->reference, $image->reference, 'thumb']) }}"
                            alt="" class="h-full w-full rounded-lg object-cover" width="96" height="96">
                    </button>
                @endforeach
            </div>
        @endif

        <dialog x-ref="viewer" aria-label="Galerie photo de l’annonce"
            class="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none bg-black/95 text-white backdrop:bg-black"
            @touchstart.passive="start = $event.touches[0].clientX"
            @touchend.passive="let dx = $event.changedTouches[0].clientX - start; if (Math.abs(dx) > 60) move(dx < 0 ? 1 : -1)">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <p class="text-sm font-semibold" aria-live="polite" x-text="(photo + 1) + ' / ' + photos.length"></p>
                    <button type="button" autofocus @click="$refs.viewer.close()" class="grid size-10 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Fermer la galerie">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-3 pb-5 sm:px-10">
                    <img :src="photos[photo]" alt="{{ $displayTitle }}" class="max-h-full max-w-full rounded-xl object-contain">
                    @if ($photos->count() > 1)
                        <button type="button" @click="move(-1)" class="absolute left-2 grid size-11 place-items-center rounded-full bg-black/60 backdrop-blur hover:bg-black/80 sm:left-5" aria-label="Photo précédente">
                            <x-icon name="chevron-left" class="size-6" />
                        </button>
                        <button type="button" @click="move(1)" class="absolute right-2 grid size-11 place-items-center rounded-full bg-black/60 backdrop-blur hover:bg-black/80 sm:right-5" aria-label="Photo suivante">
                            <x-icon name="chevron-right" class="size-6" />
                        </button>
                    @endif
                </div>
            </div>
        </dialog>
    </section>
@else
    <div class="offer-photo grid w-full place-items-center rounded-2xl border border-market-line bg-market-sand text-market-muted">
        <div class="text-center">
            <x-icon name="photo" class="mx-auto size-10" />
            <p class="mt-2 text-sm font-semibold">Photos à venir</p>
        </div>
    </div>
@endif
