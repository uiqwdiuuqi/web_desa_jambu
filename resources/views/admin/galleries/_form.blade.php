<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="title" class="mb-2 block font-semibold">Judul galeri</label>
        <input id="title" name="title" value="{{ old('title', $gallery->title ?? '') }}" maxlength="220" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
        @error('title') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="description" class="mb-2 block font-semibold">Deskripsi</label>
        <textarea id="description" name="description" rows="5" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('description', $gallery->description ?? '') }}</textarea>
        @error('description') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    @if (! empty($photos))
        <fieldset class="space-y-4">
            <legend class="mb-3 text-lg font-bold">Foto yang sudah ada</legend>
            @foreach ($photos as $photo)
                <div class="grid gap-4 rounded-xl border border-slate-200 p-4 sm:grid-cols-[9rem_minmax(0,1fr)]">
                    <img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] ?? '' }}" loading="lazy" class="aspect-[4/3] w-full rounded-lg object-cover">
                    <div class="space-y-3">
                        <label class="block text-sm font-medium">Caption
                            <input name="items[{{ $photo['id'] }}][caption]" value="{{ old('items.'.$photo['id'].'.caption', $photo['caption'] ?? '') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="block text-sm font-medium">Teks alternatif
                            <input name="items[{{ $photo['id'] }}][alt_text]" value="{{ old('items.'.$photo['id'].'.alt_text', $photo['alt'] ?? '') }}" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="block text-sm font-medium">Urutan
                            <input type="number" min="0" name="items[{{ $photo['id'] }}][sort_order]" value="{{ old('items.'.$photo['id'].'.sort_order', $photo['sort_order'] ?? 0) }}" class="mt-1 w-24 rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="items[{{ $photo['id'] }}][remove]" value="1" @checked(old('items.'.$photo['id'].'.remove'))>
                            Lepaskan dari galeri
                        </label>
                    </div>
                </div>
            @endforeach
        </fieldset>
    @endif

    <fieldset
        class="space-y-3 rounded-xl border border-slate-200 p-4"
        x-data="{
            previews: [],
            updatePreviews(event) {
                this.clearPreviews();
                this.previews = Array.from(event.target.files).map(file => ({
                    name: file.name,
                    src: URL.createObjectURL(file)
                }));
            },
            clearPreviews() {
                this.previews.forEach(preview => URL.revokeObjectURL(preview.src));
                this.previews = [];
            },
            destroy() { this.clearPreviews(); }
        }"
    >
        <legend class="px-1 text-lg font-bold">Tambah foto</legend>
        <label for="photos" class="block text-sm text-slate-700">Pilih beberapa foto JPG, PNG, atau WebP.</label>
        <input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple @change="updatePreviews($event)" class="block w-full text-sm">
        @error('photos') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        @error('photos.*') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="(preview, index) in previews" :key="preview.src">
                <div class="space-y-2 rounded-lg border border-slate-200 p-3">
                    <img :src="preview.src" :alt="preview.name" class="aspect-[4/3] w-full rounded-lg object-cover">
                    <p class="break-words text-sm text-slate-600" x-text="preview.name"></p>
                    <label class="block text-sm">Caption
                        <input :name="`photo_meta[${index}][caption]`" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label class="block text-sm">Teks alternatif
                        <input :name="`photo_meta[${index}][alt_text]`" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label class="block text-sm">Urutan
                        <input type="number" min="0" :name="`photo_meta[${index}][sort_order]`" :value="index" class="mt-1 w-24 rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                </div>
            </template>
        </div>
    </fieldset>

    <button type="submit" class="min-h-11 rounded-lg bg-emerald-800 px-5 py-2 font-semibold text-white hover:bg-emerald-900">Simpan draf</button>
</form>
