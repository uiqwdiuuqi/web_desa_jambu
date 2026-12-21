@extends('layouts.admin')

@section('title', 'Kelola Berita')
@section('page-heading', 'Berita')
@section('content')
@php
        $canReviewNews = auth()->user()
            ->roles()
            ->whereIn('slug', [
                \App\Models\Role::ADMINISTRATOR,
                \App\Models\Role::SUPER_ADMIN,
            ])
            ->exists();

        $statusLabels = [
            'draft' => 'Draft',
            'pending_review' => 'Menunggu review',
            'revision_required' => 'Perlu revisi',
            'published' => 'Diterbitkan',
            'archived' => 'Diarsipkan',
        ];
    @endphp
<div class="mx-auto max-w-7xl px-6 py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold">Daftar berita</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Berita harus melalui review sebelum diterbitkan.
                </p>
            </div>

            <a href="{{ route('admin.news.create') }}"
               style="display:inline-block;padding:10px 16px;border-radius:8px;background:#166534;color:#fff;font-size:14px;font-weight:600;text-decoration:none;">
                Buat draft berita
            </a>
        </div>
@if ($errors->any())
            <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Judul</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Penulis</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Kategori</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Status</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-200">
                    @forelse ($news as $item)
                        <tr>
                            <td class="px-5 py-4 text-sm font-medium">{{ $item->title }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ $item->author?->name ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ $item->category?->name ?? 'Tanpa kategori' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm">
                                <x-admin.status-badge :status="$item->status" />
                            </td>
                            <td class="min-w-64 px-5 py-4 text-sm">
                                @if (in_array($item->status->value, ['draft', 'revision_required'], true))
                                    <a href="{{ route('admin.news.edit', $item) }}"
                                       class="font-semibold text-blue-700 hover:underline">
                                        Buka draft
                                    </a>
                                @elseif ($canReviewNews && $item->status->value === 'pending_review')
                                    <a
                                        href="{{ route('admin.news.preview', $item) }}"
                                        style="display:inline-block;margin-bottom:10px;color:#1d4ed8;font-weight:600;text-decoration:underline;"
                                    >
                                        Lihat draft
                                    </a>
                                    <div class="space-y-3">
                                        <form
                                            method="POST"
                                            action="{{ route('admin.news.request-revision', $item) }}"
                                            onsubmit="return confirm('Kembalikan berita ini untuk revisi?')"
                                        >
                                            @csrf
                                            <label class="mb-1 block text-xs font-medium" for="note-{{ $item->id }}">
                                                Catatan revisi
                                            </label>
                                            <textarea
                                                id="note-{{ $item->id }}"
                                                name="note"
                                                rows="2"
                                                maxlength="2000"
                                                required
                                                class="w-full rounded border border-slate-300 px-2 py-1"
                                            ></textarea>
                                            <button
                                                type="submit"
                                                style="margin-top:6px;padding:7px 10px;border:0;border-radius:6px;background:#b45309;color:#fff;font-weight:600;cursor:pointer;"
                                            >
                                                Minta revisi
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.news.publish', $item) }}"
                                            onsubmit="return confirm('Terbitkan berita ini?')"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                style="padding:7px 10px;border:0;border-radius:6px;background:#166534;color:#fff;font-weight:600;cursor:pointer;"
                                            >
                                                Terbitkan
                                            </button>
                                        </form>
                                    </div>
                                @elseif ($item->status->value === 'published')
                                    <a href="{{ route('admin.news.edit', $item) }}" class="font-semibold text-blue-700 hover:underline">
                                        Buat revisi
                                    </a>
                                    @if ($canReviewNews)
                                        <form class="mt-3" method="POST" action="{{ route('admin.news.archive', $item) }}" onsubmit="return confirm('Arsipkan berita ini?')">
                                            @csrf
                                            <button type="submit" style="padding:7px 10px;border:0;border-radius:6px;background:#475569;color:#fff;font-weight:600;cursor:pointer;">Arsipkan</button>
                                        </form>
                                    @endif
                                @elseif ($canReviewNews && $item->status->value === 'archived')
                                    <form method="POST" action="{{ route('admin.news.reopen', $item) }}" onsubmit="return confirm('Buka kembali sebagai draft?')">
                                        @csrf
                                        <button type="submit" style="padding:7px 10px;border:0;border-radius:6px;background:#166534;color:#fff;font-weight:600;cursor:pointer;">Buka kembali sebagai draft</button>
                                    </form>
                                @else
                                    <span class="text-slate-500">Tidak ada aksi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-600">
                                <x-admin.empty-state title="Belum ada berita" description="Berita akan muncul di sini setelah disimpan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <div class="mt-5">
            {{ $news->links() }}
        </div>
@endsection
