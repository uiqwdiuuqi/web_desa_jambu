@extends('layouts.admin')

@section('title', 'Ubah Berita')
@section('page-heading', 'Berita')
@section('content')
<div class="mx-auto max-w-4xl px-6 py-10">
        <a href="{{ route('admin.news.index') }}" class="font-semibold text-blue-700">
            &larr; Kembali ke daftar berita
        </a>

        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-bold">Ubah draft berita</h1>

            @php
                $statusLabels = [
                    'draft' => 'Draft',
                    'pending_review' => 'Menunggu review',
                    'revision_required' => 'Perlu revisi',
                    'published' => 'Diterbitkan',
                    'archived' => 'Diarsipkan',
                ];
            @endphp

            <p class="mt-2 text-sm text-slate-600">
                Status saat ini:
                <strong>{{ $statusLabels[$news->status->value] ?? $news->status->value }}</strong>
            </p>
@if ($errors->any())
                <div class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('admin.news.update', $news) }}"
                class="mt-6 space-y-5"
             enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div>
                    <label for="title" class="mb-1 block text-sm font-medium">Judul</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title', $news->title) }}"
                        maxlength="220"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >
                    @error('title')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="slug" class="mb-1 block text-sm font-medium">Slug URL</label>
                    <input
                        id="slug"
                        name="slug"
                        type="text"
                        value="{{ old('slug', $news->slug) }}"
                        maxlength="240"
                        required
                        pattern="[A-Za-z0-9_-]+"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >
                    @error('slug')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category_id" class="mb-1 block text-sm font-medium">Kategori</label>
                    <select
                        id="category_id"
                        name="category_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >
                        <option value="">Tanpa kategori</option>
                        @foreach ($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                @selected((string) old('category_id', $news->category_id) === (string) $category->id)
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                <div>
                                        @if ($news->coverMedia)
                        <img
                            src="{{ route('admin.news.cover-image', $news) }}"
                            alt="{{ $news->coverMedia->alt_text ?? '' }}"
                            style="display:block;max-width:100%;max-height:360px;margin:12px 0;object-fit:contain;border-radius:8px;"
                        >
                    @endif<label for="cover_image" class="mb-1 block text-sm font-medium">Ganti gambar sampul (opsional)</label>
                    <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    <p class="mt-1 text-sm text-slate-600">JPG, PNG, atau WEBP; maksimal 2 MB. Kosongkan jika tidak diganti.</p>
                    @error('cover_image') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cover_alt_text" class="mb-1 block text-sm font-medium">Teks alternatif gambar (opsional)</label>
                    <input id="cover_alt_text" name="cover_alt_text" type="text" value="{{ old('cover_alt_text', $news->coverMedia?->alt_text) }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @error('cover_alt_text') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cover_caption" class="mb-1 block text-sm font-medium">Keterangan gambar (opsional)</label>
                    <input id="cover_caption" name="cover_caption" type="text" value="{{ old('cover_caption', $news->coverMedia?->caption) }}" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @error('cover_caption') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                    <label for="body" class="mb-1 block text-sm font-medium">Isi berita</label>
                    <textarea
                        id="body"
                        name="body"
                        rows="12"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >{{ old('body', $news->body) }}</textarea>
                    @error('body')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    style="padding:11px 18px;border:0;border-radius:8px;background:#166534;color:#fff;font-weight:600;cursor:pointer;"
                >
                    Simpan perubahan
                </button>
            </form>

            @if (in_array($news->status, [\App\Enums\PublicationStatus::Draft, \App\Enums\PublicationStatus::RevisionRequired], true)
                && (int) $news->author_id === (int) auth()->id()
                && auth()->user()->roles()->whereIn('slug', [\App\Models\Role::ADMINISTRATOR, \App\Models\Role::SUPER_ADMIN])->exists())
                <form class="mt-4" method="POST" action="{{ route('admin.news.publish', $news) }}" onsubmit="return confirm('Terbitkan berita ini sekarang?')">
                    @csrf
                    <button type="submit" style="padding:11px 18px;border:0;border-radius:8px;background:#1d4ed8;color:#fff;font-weight:600;cursor:pointer;">Terbitkan langsung</button>
                </form>
            @endif
            @if (in_array($news->status, [
                \App\Enums\PublicationStatus::Draft,
                \App\Enums\PublicationStatus::RevisionRequired,
            ], true))
                <div class="mt-6 border-t border-slate-200 pt-5">
                    <p class="mb-3 text-sm text-slate-600">
                        Simpan perubahan terlebih dahulu sebelum mengajukan berita untuk review.
                    </p>

                    <form
                        method="POST"
                        action="{{ route('admin.news.submit-review', $news) }}"
                        onsubmit="return confirm('Ajukan berita ini untuk review?')"
                    >
                        @csrf
                        <button
                            type="submit"
                            style="padding:11px 18px;border:0;border-radius:8px;background:#1d4ed8;color:#fff;font-weight:600;cursor:pointer;"
                        >
                            Ajukan untuk review
                        </button>
                    </form>
                </div>
            @endif
        </section>
@endsection
