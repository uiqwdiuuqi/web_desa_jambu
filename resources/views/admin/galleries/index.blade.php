@extends('layouts.admin')

@section('title', 'Kelola Galeri')
@section('page-heading', 'Kelola Galeri')

@section('content')
    <div class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-950">Daftar galeri</h1>
                <p class="mt-1 text-slate-600">Kelola dokumentasi kegiatan desa.</p>
            </div>
            <a href="{{ $createUrl }}" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-800 px-4 py-2 font-semibold text-white">Buat galeri</a>
        </header>

        <form method="GET" class="flex flex-wrap gap-3">
            <label class="sr-only" for="gallery-search">Cari galeri</label>
            <input id="gallery-search" type="search" name="search" value="{{ request('search') }}" placeholder="Cari judul galeri" class="min-h-11 min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2">
            <label class="sr-only" for="gallery-status">Status</label>
            <select id="gallery-status" name="status" class="min-h-11 rounded-lg border border-slate-300 bg-white px-3 py-2">
                <option value="">Semua status</option>
                @foreach (['draft' => 'Draf', 'pending_review' => 'Menunggu review', 'revision_required' => 'Perlu revisi', 'published' => 'Terbit', 'archived' => 'Arsip'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="min-h-11 rounded-lg border border-slate-300 bg-white px-4 font-semibold">Terapkan</button>
        </form>

        @if ($galleries->isNotEmpty())
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($galleries as $gallery)
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @if ($gallery->thumbnail_url)
                            <img src="{{ $gallery->thumbnail_url }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        @else
                            <div class="flex aspect-[4/3] items-center justify-center bg-slate-100 text-slate-600">Tanpa foto</div>
                        @endif
                        <div class="space-y-2 p-5">
                            <x-admin.status-badge :status="$gallery->status" />
                            <h2 class="text-xl font-bold">{{ $gallery->title }}</h2>
                            <p class="text-sm text-slate-600">{{ $gallery->items_count }} foto · {{ $gallery->manager_name }}</p>
                            <p class="text-sm text-slate-600">{{ $gallery->updated_at?->translatedFormat('d F Y') }}</p>
                            <a href="{{ $gallery->admin_url }}" class="inline-flex min-h-11 items-center font-semibold text-emerald-800 underline">Lihat detail</a>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $galleries->links() }}
        @else
            <x-admin.empty-state title="Belum ada galeri" description="Galeri akan tampil setelah dibuat." />
        @endif
    </div>
@endsection
