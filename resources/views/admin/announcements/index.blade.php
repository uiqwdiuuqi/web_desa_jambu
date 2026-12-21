@extends('layouts.admin')

@section('title', 'Kelola Pengumuman')
@section('page-heading', 'Pengumuman')
@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="text-sm font-semibold text-brand-green">Informasi resmi desa</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Daftar pengumuman</h1><p class="mt-2 text-slate-600">Kelola draf, pemeriksaan, dan publikasi pengumuman.</p></div>
            @if ($canCreate)<a href="{{ route('admin.announcements.create') }}" class="inline-flex min-h-12 items-center rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white hover:bg-emerald-900">Tambah pengumuman</a>@endif
        </div>
        <form method="GET" action="{{ route('admin.announcements.index') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2"><label for="search" class="mb-1 block text-sm font-semibold">Cari judul atau ringkasan</label><input id="search" name="search" type="search" value="{{ request('search') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="Kata pencarian"></div>
            <div><label for="status" class="mb-1 block text-sm font-semibold">Status</label><select id="status" name="status" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ ['draft' => 'Draft', 'pending_review' => 'Menunggu review', 'revision_required' => 'Perlu revisi', 'published' => 'Diterbitkan', 'archived' => 'Diarsipkan'][$status->value] }}</option>@endforeach</select></div>
            <div><label for="date_from" class="mb-1 block text-sm font-semibold">Dibuat dari</label><input id="date_from" name="date_from" type="date" value="{{ request('date_from') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            <div><label for="date_to" class="mb-1 block text-sm font-semibold">Sampai</label><input id="date_to" name="date_to" type="date" value="{{ request('date_to') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            @if ($authors->isNotEmpty())<div><label for="author_id" class="mb-1 block text-sm font-semibold">Penulis</label><select id="author_id" name="author_id" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Semua penulis</option>@foreach ($authors as $author)<option value="{{ $author->id }}" @selected((string) request('author_id') === (string) $author->id)>{{ $author->name }}</option>@endforeach</select></div>@endif
            <div class="flex items-end gap-2"><button class="min-h-11 rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white">Terapkan filter</button><a href="{{ route('admin.announcements.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-4 py-2 font-semibold">Reset</a></div>
        </form>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Tabel pengumuman">
            <div class="overflow-x-auto"><table class="min-w-[820px] w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Pengumuman</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Penulis</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Tanggal</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($announcements as $announcement)
                        <tr class="align-top"><td class="max-w-md px-4 py-4"><div class="flex items-start gap-3">@php $listCover = $announcement->displayRevision?->announcementMedia?->firstWhere('kind', 'cover'); @endphp @if ($listCover?->media)<img src="{{ route('admin.announcements.file', [$announcement, $listCover]) }}" alt="" class="size-16 shrink-0 rounded-lg border border-slate-200 object-cover">@else<div class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-xs font-semibold text-emerald-900">Info</div>@endif<div class="min-w-0"><p class="font-semibold text-slate-900">{{ $announcement->title ?: 'Tanpa judul' }}</p><p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $announcement->summary ?: 'Ringkasan belum diisi.' }}</p><p class="mt-1 break-all text-xs text-slate-500">/pengumuman/{{ $announcement->slug ?: '—' }}</p></div></div></td><td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{{ $announcement->author?->name ?? '—' }}</td><td class="whitespace-nowrap px-4 py-4"><x-admin.status-badge :status="$announcement->display_status" /></td><td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{{ ($announcement->published_at ?? $announcement->created_at)?->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-4"><div class="flex flex-wrap gap-2">
                                <a href="{{ route('admin.announcements.show', $announcement) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Detail</a>
                                @if (in_array($announcement->display_status, ['draft', 'revision_required', 'published'], true))<a href="{{ route('admin.announcements.edit', $announcement) }}" class="inline-flex min-h-10 items-center rounded-lg border border-emerald-800 px-3 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-50">{{ $announcement->display_status === 'published' ? 'Buat revisi' : 'Ubah draf' }}</a>@endif
                                @if ($canReview && in_array($announcement->display_status, ['pending_review'], true))<a href="{{ route('admin.announcements.show', $announcement) }}#review" class="inline-flex min-h-10 items-center rounded-lg bg-emerald-800 px-3 py-2 text-sm font-semibold text-white">Tinjau</a>@endif
                                @if ($canReview && $announcement->display_status === 'archived')<form method="POST" action="{{ route('admin.announcements.reopen', $announcement) }}" onsubmit="return window.confirm('Buka kembali sebagai draf?')">@csrf<button type="submit" class="min-h-10 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">Buka kembali</button></form>@endif
                            </div></td></tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12"><x-admin.empty-state title="Belum ada pengumuman" description="Gunakan tombol Tambah pengumuman untuk membuat draf pertama." /></td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $announcements->links() }}</div>
        </section>
    </div>
@endsection