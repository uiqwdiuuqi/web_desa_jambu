@php
    $isEditing = $mode === 'edit';
    $titleValue = old('title', $announcement?->title ?? '');
    $slugValue = old('slug', $announcement?->slug ?? '');
    $currentCover = $revision?->announcementMedia?->firstWhere('kind', 'cover');
    $currentAttachments = $revision?->announcementMedia?->where('kind', 'attachment')->values() ?? collect();
    $initialRows = old('attachments', []);
    $rowCount = max(1, count($initialRows));
    $isAdministrator = auth()->user()->roles()->whereIn('slug', [\App\Models\Role::ADMINISTRATOR, \App\Models\Role::SUPER_ADMIN])->exists();
    $canPublish = $isEditing ? auth()->user()->can('publish', $announcement) : $isAdministrator;
@endphp

<section class="mx-auto max-w-5xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8"
         x-data="{ slug: @js($slugValue), slugEdited: {{ $slugValue !== '' ? 'true' : 'false' }}, imagePreview: null, attachmentRows: @js(collect(range(0, $rowCount - 1))->map(fn ($index) => ['label' => $initialRows[$index]['label'] ?? ''])->all()), maxRows: 5 }">
    <div class="mb-7">
        <p class="text-sm font-semibold text-brand-green">{{ $isEditing ? 'Draf pengumuman' : 'Pengumuman baru' }}</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $isEditing ? 'Ubah pengumuman' : 'Buat pengumuman' }}</h1>
        <p class="mt-2 leading-6 text-slate-600">Isi teks menggunakan Markdown sederhana. Pengumuman akan tetap privat sampai diterbitkan.</p>
    </div>

    <form method="POST" action="{{ $isEditing ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" enctype="multipart/form-data"
          @submit="if ($event.submitter?.value === 'publish' && ! window.confirm('Terbitkan pengumuman ini sekarang?')) $event.preventDefault()">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="title" class="mb-1.5 block text-sm font-semibold text-slate-800">Judul pengumuman <span class="text-red-700" aria-hidden="true">*</span></label>
                <input id="title" name="title" value="{{ $titleValue }}" maxlength="220" required
                       @input="if (! slugEdited) slug = $event.target.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')"
                       aria-describedby="title-help" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-brand-green focus:outline-none focus:ring-2 focus:ring-brand-green/30">
                <p id="title-help" class="mt-1 text-sm text-slate-600">Maksimal 220 karakter.</p>
                @error('title')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="slug" class="mb-1.5 block text-sm font-semibold text-slate-800">Alamat URL (slug) <span class="text-red-700" aria-hidden="true">*</span></label>
                <input id="slug" name="slug" x-model="slug" @input="slugEdited = true" maxlength="240" pattern="[a-z0-9]+(-[a-z0-9]+)*" required
                       aria-describedby="slug-help" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-brand-green focus:outline-none focus:ring-2 focus:ring-brand-green/30">
                <p id="slug-help" class="mt-1 text-sm text-slate-600">Huruf kecil, angka, dan tanda hubung. Alamat harus unik.</p>
                @error('slug')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="summary" class="mb-1.5 block text-sm font-semibold text-slate-800">Ringkasan <span class="text-red-700" aria-hidden="true">*</span></label>
                <textarea id="summary" name="summary" rows="3" maxlength="500" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-brand-green focus:outline-none focus:ring-2 focus:ring-brand-green/30">{{ old('summary', $announcement?->summary ?? '') }}</textarea>
                <p class="mt-1 text-sm text-slate-600">Maksimal 500 karakter. Ringkasan tampil pada kartu pengumuman.</p>
                @error('summary')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="body" class="mb-1.5 block text-sm font-semibold text-slate-800">Isi pengumuman <span class="text-red-700" aria-hidden="true">*</span></label>
                <textarea id="body" name="body" rows="14" maxlength="50000" required aria-describedby="body-help" class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base leading-7 focus:border-brand-green focus:outline-none focus:ring-2 focus:ring-brand-green/30">{{ old('body', $announcement?->body ?? '') }}</textarea>
                <p id="body-help" class="mt-1 text-sm leading-6 text-slate-600">Format Markdown: `## Subjudul`, `- daftar`, `1. langkah`, `[teks tautan](https://...)`, `**tebal**`, `*miring*`. HTML mentah dibuang saat ditampilkan.</p>
                @error('body')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="priority" class="mb-1.5 block text-sm font-semibold text-slate-800">Prioritas</label>
                <select id="priority" name="priority" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
                    @foreach (range(0, 9) as $priority)
                        <option value="{{ $priority }}" @selected((int) old('priority', $announcement?->priority ?? 0) === $priority)>{{ $priority === 0 ? 'Normal' : 'Prioritas '.$priority }}</option>
                    @endforeach
                </select>
                @error('priority')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="valid_from" class="mb-1.5 block text-sm font-semibold text-slate-800">Mulai ditampilkan</label>
                <input id="valid_from" name="valid_from" type="datetime-local" value="{{ old('valid_from', $announcement?->valid_from?->format('Y-m-d\TH:i')) }}" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
                @error('valid_from')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="valid_until" class="mb-1.5 block text-sm font-semibold text-slate-800">Berakhir ditampilkan</label>
                <input id="valid_until" name="valid_until" type="datetime-local" value="{{ old('valid_until', $announcement?->valid_until?->format('Y-m-d\TH:i')) }}" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
                <p class="mt-1 text-sm text-slate-600">Kosongkan jika tidak ada batas akhir.</p>
                @error('valid_until')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-7 border-t border-slate-200 pt-6">
            <h2 class="text-lg font-bold text-slate-900">Gambar utama <span class="text-sm font-normal text-slate-600">(opsional, maksimal 5 MB)</span></h2>
            <div class="mt-3 grid gap-5 sm:grid-cols-[minmax(0,1fr)_16rem]">
                <div>
                    <label for="cover_image" class="mb-1.5 block text-sm font-semibold text-slate-800">Pilih JPG, PNG, atau WebP</label>
                    <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" @change="imagePreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="block min-h-12 w-full rounded-lg border border-slate-300 p-2 text-sm">
                    <label for="cover_alt_text" class="mb-1.5 mt-4 block text-sm font-semibold text-slate-800">Teks alternatif</label>
                    <input id="cover_alt_text" name="cover_alt_text" value="{{ old('cover_alt_text', $currentCover?->media?->alt_text ?? '') }}" maxlength="255" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
                    <label for="cover_caption" class="mb-1.5 mt-4 block text-sm font-semibold text-slate-800">Keterangan gambar</label>
                    <input id="cover_caption" name="cover_caption" value="{{ old('cover_caption', $currentCover?->media?->caption ?? '') }}" maxlength="2000" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
                    @if ($isEditing && $currentCover)
                        <label class="mt-4 flex min-h-11 items-center gap-2 text-sm font-medium text-slate-800"><input type="checkbox" name="remove_cover" value="1" class="size-4 rounded border-slate-400"> Hapus gambar dari revisi ini</label>
                        <p class="mt-1 text-xs leading-5 text-slate-600">Gambar yang masih dipakai versi terbit sebelumnya tetap tersimpan.</p>
                    @endif
                    @error('cover_image')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-2">
                    <p class="px-2 py-1 text-xs font-semibold uppercase tracking-wide text-slate-600">Pratinjau</p>
                    <template x-if="imagePreview"><img :src="imagePreview" alt="Pratinjau gambar utama" class="aspect-[4/3] w-full rounded-lg object-cover"></template>
                    @if ($currentCover?->media)
                        <img x-show="!imagePreview" src="{{ route('admin.announcements.file', [$announcement, $currentCover]) }}" alt="{{ $currentCover->media->alt_text ?? 'Gambar utama saat ini' }}" class="aspect-[4/3] w-full rounded-lg object-cover">
                    @else
                        <div x-show="!imagePreview" class="flex aspect-[4/3] items-center justify-center rounded-lg bg-emerald-50 px-5 text-center text-sm text-emerald-900">Belum ada gambar utama</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-7 border-t border-slate-200 pt-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div><h2 class="text-lg font-bold text-slate-900">Lampiran PDF</h2><p class="mt-1 text-sm text-slate-600">Maksimal lima PDF, masing-masing maksimal 10 MB.</p></div>
                <button type="button" @click="if (attachmentRows.length < maxRows) attachmentRows.push({label: ''})" class="min-h-11 rounded-lg border border-emerald-800 px-4 py-2 font-semibold text-emerald-900 hover:bg-emerald-50">Tambah lampiran</button>
            </div>
            <template x-for="(row, index) in attachmentRows" :key="index">
                <div class="mt-4 grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-2">
                    <div><label :for="'attachment-label-' + index" class="mb-1.5 block text-sm font-semibold">Judul dokumen</label><input :id="'attachment-label-' + index" :name="'attachments[' + index + '][label]'" x-model="row.label" maxlength="180" class="min-h-12 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base"></div>
                    <div><label :for="'attachment-file-' + index" class="mb-1.5 block text-sm font-semibold">Berkas PDF</label><input :id="'attachment-file-' + index" :name="'attachments[' + index + '][file]'" type="file" accept="application/pdf,.pdf" class="block min-h-12 w-full rounded-lg border border-slate-300 p-2 text-sm"></div>
                    <div class="sm:col-span-2"><button type="button" @click="if (attachmentRows.length > 1) attachmentRows.splice(index, 1)" class="min-h-10 text-sm font-semibold text-red-700 hover:underline">Hapus baris unggah</button></div>
                </div>
            </template>
            @if ($currentAttachments->isNotEmpty())
                <h3 class="mt-6 font-semibold text-slate-900">Lampiran yang sudah tersimpan pada revisi ini</h3>
                <ul class="mt-2 divide-y divide-slate-200 rounded-xl border border-slate-200">
                    @foreach ($currentAttachments as $asset)
                        <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                            <a href="{{ route('admin.announcements.file', [$announcement, $asset]) }}" class="min-h-11 flex items-center gap-2 font-medium text-emerald-900 underline underline-offset-2" target="_blank" rel="noopener">{{ $asset->label ?: $asset->media?->original_name_safe }} <span class="text-sm text-slate-600">({{ number_format(($asset->media?->size_bytes ?? 0) / 1024, 0) }} KB)</span></a>
                            <label class="flex min-h-11 items-center gap-2 text-sm font-medium text-red-800"><input type="checkbox" name="remove_assets[]" value="{{ $asset->id }}" class="size-4 rounded border-slate-400"> Hapus dari revisi ini</label>
                        </li>
                    @endforeach
                </ul>
            @endif
            @error('attachments')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            @foreach ($errors->get('attachments.*.file') as $messages)
                @foreach ($messages as $message)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@endforeach
            @endforeach
            @foreach ($errors->get('attachments.*.label') as $messages)
                @foreach ($messages as $message)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@endforeach
            @endforeach
        </div>

        <div class="mt-8 flex flex-wrap gap-3 border-t border-slate-200 pt-6">
            <button type="submit" name="intent" value="draft" class="min-h-12 rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white hover:bg-emerald-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800">Simpan draf</button>
            <button type="submit" name="intent" value="review" class="min-h-12 rounded-lg border border-emerald-800 px-5 py-3 font-semibold text-emerald-900 hover:bg-emerald-50">Simpan dan ajukan review</button>
            @if ($canPublish)
                <button type="submit" name="intent" value="publish" class="min-h-12 rounded-lg bg-brand-green px-5 py-3 font-semibold text-white hover:bg-brand-green-dark">Simpan dan terbitkan</button>
            @endif
            <a href="{{ route('admin.announcements.index') }}" class="inline-flex min-h-12 items-center rounded-lg border border-slate-300 px-5 py-3 font-semibold text-slate-800 hover:bg-slate-50">Batal</a>
        </div>
    </form>
</section>