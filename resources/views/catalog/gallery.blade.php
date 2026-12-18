@if ($cover)
    <section aria-label="Photos de l’annonce" class="space-y-3"
        x-data="{ photos: @js($photos), photo: 0, start: 0, move(step) { this.photo = (this.photo + step + this.photos.length) % this.photos.length } }"
        @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)">
        <button type="button" @click="$refs.viewer.showModal()" aria-label="Ouvrir la galerie photo"
            class="relative block aspect-[4/3] w-full overflow-hidden rounded-3xl bg-stone-200 focus-visible:outline-offset-[-4px] sm:aspect-[16/9]">
            <img src="{{ $socialImage }}" :src="photos[photo]" alt="{{ $displayTitle }}"
                class="h-full w-full object-contain" fetchpriority="high" width="1200" height="900">
            <span class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-black/60 px-3 py-1.5 text-xs font-bold text-white backdrop-blur">
                <x-icon name="photo" class="size-4" />
                <span aria-live="polite" x-text="(photo + 1) + ' / ' + photos.length">1 / {{ $photos->count() }}</span>
            </span>
        </button>
        @if ($photos->count() > 1)
            <div class="flex justify-center gap-2">
                @foreach ($listing->images as $image)
                    <button type="button" @click="photo = {{ $loop->index }}" aria-label="Afficher la photo {{ $loop->iteration }}"
                        :aria-pressed="photo === {{ $loop->index }}"
                        class="aspect-square w-20 min-w-0 overflow-hidden rounded-xl border-2 border-transparent p-0.5 aria-pressed:border-market-green">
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
    <div class="grid aspect-[16/9] place-items-center rounded-3xl border border-market-line bg-market-sand text-market-muted sm:aspect-[16/7]">
        <div class="text-center">
            <x-icon name="photo" class="mx-auto size-10" />
            <p class="mt-2 text-sm font-semibold">Photos à venir</p>
        </div>
    </div>
@endif
