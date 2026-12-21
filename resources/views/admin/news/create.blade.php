@extends('layouts.admin')

@section('title', 'Buat Draft Berita')
@section('page-heading', 'Berita')
@section('content')
<div class="mx-auto max-w-4xl px-6 py-10">
        <a href="{{ route('admin.news.index') }}" class="font-semibold text-blue-700">
            &larr; Kembali ke daftar berita
        </a>

        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-bold">Buat draft berita</h1>
            <p class="mt-1 text-sm text-slate-600">
                Berita akan disimpan sebagai draft. Status tidak dapat diubah dari form ini.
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

            <form method="POST" action="{{ route('admin.news.store') }}" class="mt-6 space-y-5" enctype="multipart/form-data">
                @csrf

                <div>
                    <label for="title" class="mb-1 block text-sm font-medium">Judul</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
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
                        value="{{ old('slug') }}"
                        maxlength="240"
                        required
                        pattern="[A-Za-z0-9_-]+"
                        placeholder="contoh-judul-berita"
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
                                @selected((string) old('category_id') === (string) $category->id)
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
                    <label for="cover_image" class="mb-1 block text-sm font-medium">Gambar sampul</label>
                    <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    <p class="mt-1 text-sm text-slate-600">JPG, PNG, atau WEBP; maksimal 2 MB.</p>
                    @error('cover_image') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cover_alt_text" class="mb-1 block text-sm font-medium">Teks alternatif gambar (opsional)</label>
                    <input id="cover_alt_text" name="cover_alt_text" type="text" value="{{ old('cover_alt_text') }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @error('cover_alt_text') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cover_caption" class="mb-1 block text-sm font-medium">Keterangan gambar (opsional)</label>
                    <input id="cover_caption" name="cover_caption" type="text" value="{{ old('cover_caption') }}" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @error('cover_caption') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                    <label for="body" class="mb-1 block text-sm font-medium">Isi berita</label>
                    <textarea
                        id="body"
                        name="body"
                        rows="12"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="submit"
                        style="padding:11px 18px;border:0;border-radius:8px;background:#166534;color:#fff;font-weight:600;cursor:pointer;"
                    >
                        Simpan sebagai draft
                    </button>

                    <a href="{{ route('admin.news.index') }}"
                       class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold">
                        Batal
                    </a>
                </div>
            </form>
        </section>
@endsection
