@props(['images' => []])

<div
    x-data="{
        photos: @js(collect($images)->values()->all()),
        index: 0,
        galleryOpen: false,
        previousOverflow: '',
        openGallery(position) {
            this.index = position;
            this.galleryOpen = true;
            this.previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            this.$refs.dialog.showModal();
        },
        closeGallery() {
            this.$refs.dialog.close();
        },
        restorePage() {
            document.body.style.overflow = this.previousOverflow;
            this.galleryOpen = false;
        },
        move(direction) {
            if (this.photos.length > 1) {
                this.index = (this.index + direction + this.photos.length) % this.photos.length;
            }
        }
    }"
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (collect($images)->values() as $image)
            <figure class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <button
                    type="button"
                    class="block w-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800"
                    @click="openGallery({{ $loop->index }})"
                    aria-label="Perbesar foto {{ $loop->iteration }}{{ ! empty($image['alt']) ? ': '.$image['alt'] : '' }}"
                >
                    <img
                        src="{{ $image['src'] }}"
                        alt="{{ $image['alt'] ?? '' }}"
                        loading="lazy"
                        class="aspect-[4/3] w-full object-cover"
                    >
                </button>
                @if (! empty($image['caption']))
                    <figcaption class="px-4 py-3 text-sm text-slate-700">{{ $image['caption'] }}</figcaption>
                @endif
            </figure>
        @endforeach
    </div>

    <dialog
        x-ref="dialog"
        @close="restorePage()"
        @click.self="closeGallery()"
        @keydown.left.prevent="move(-1)"
        @keydown.right.prevent="move(1)"
        aria-label="Pratinjau foto galeri"
        class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-5xl overflow-y-auto rounded-2xl bg-slate-950 p-4 text-white shadow-2xl backdrop:bg-black/75 sm:p-6"
    >
        <div class="flex items-center justify-between gap-3">
            <p class="text-sm text-slate-300" aria-live="polite" x-text="`${index + 1} / ${photos.length}`"></p>
            <button type="button" @click="closeGallery()" class="min-h-11 rounded-lg border border-white/40 px-4 py-2 font-semibold hover:bg-white/10">Tutup</button>
        </div>
        <img
            :src="galleryOpen ? photos[index]?.src : null"
            :alt="photos[index]?.alt || ''"
            class="mx-auto mt-4 max-h-[65dvh] w-full object-contain"
        >
        <p class="mt-3 text-center text-sm text-slate-200" x-show="photos[index]?.caption" x-text="photos[index]?.caption"></p>
        <div class="mt-4 flex justify-center gap-3" x-show="photos.length > 1">
            <button type="button" @click="move(-1)" class="min-h-11 rounded-lg border border-white/40 px-4 py-2 font-semibold hover:bg-white/10">Sebelumnya</button>
            <button type="button" @click="move(1)" class="min-h-11 rounded-lg border border-white/40 px-4 py-2 font-semibold hover:bg-white/10">Berikutnya</button>
        </div>
    </dialog>
</div>
