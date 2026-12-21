@extends('layouts.admin')

@section('title', 'Detail Pengumuman')
@section('page-heading', 'Detail Pengumuman')
@section('content')
    @php
        $cover = $revision->announcementMedia->firstWhere('kind', 'cover');
        $attachments = $revision->announcementMedia->where('kind', 'attachment');
        $bodyHtml = \Illuminate\Support\Str::markdown((string) $announcement->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    @endphp
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3"><a href="{{ route('admin.announcements.index') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-green hover:underline">← Kembali ke pengumuman</a><div class="flex flex-wrap gap-2">@if ($canUpdate)<a href="{{ route('admin.announcements.edit', $announcement) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold">Ubah</a>@endif @if ($parentStatus === 'published' && $canUpdate)<a href="{{ route('admin.announcements.edit', $announcement) }}" class="inline-flex min-h-11 items-center rounded-lg border border-emerald-800 px-4 py-2 font-semibold text-emerald-900">Buat revisi</a>@endif</div></div>
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($cover)<img src="{{ route('admin.announcements.file', [$announcement, $cover]) }}" alt="{{ $cover->media?->alt_text ?? '' }}" class="max-h-[28rem] w-full object-cover">@endif
            <div class="space-y-5 p-5 sm:p-8">
                <div class="flex flex-wrap items-center gap-3"><x-admin.status-badge :status="$revision->status" /><span class="text-sm text-slate-600">{{ $announcement->author?->name ?? $revision->creator?->name ?? '—' }}</span><span class="text-sm text-slate-600">Dibuat {{ $announcement->created_at?->translatedFormat('d F Y, H:i') }}</span>@if ($revision->published_at)<span class="text-sm text-slate-600">Diterbitkan {{ $revision->published_at->translatedFormat('d F Y, H:i') }}</span>@endif</div>
                <div><h1 class="text-3xl font-bold leading-tight text-slate-950">{{ $announcement->title }}</h1><p class="mt-3 text-lg leading-7 text-slate-700">{{ $announcement->summary }}</p></div>
                <div class="announcement-body max-w-none space-y-4 text-base leading-8 text-slate-800 [&_h1]:mt-8 [&_h1]:text-3xl [&_h1]:font-bold [&_h2]:mt-7 [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:mt-6 [&_h3]:text-xl [&_h3]:font-semibold [&_p]:mb-4 [&_ul]:my-4 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-6 [&_ol]:my-4 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:pl-6 [&_a]:font-semibold [&_a]:text-emerald-800 [&_a]:underline [&_strong]:font-bold">{!! $bodyHtml !!}</div>
                @if ($attachments->isNotEmpty())
                    <section class="border-t border-slate-200 pt-6" aria-labelledby="admin-attachments-title"><h2 id="admin-attachments-title" class="text-xl font-bold">Lampiran dokumen</h2><ul class="mt-3 divide-y divide-slate-200 rounded-xl border border-slate-200">@foreach ($attachments as $asset)<li><a href="{{ route('admin.announcements.file', [$announcement, $asset]) }}" target="_blank" rel="noopener" class="flex min-h-14 flex-wrap items-center justify-between gap-2 px-4 py-3 font-medium text-emerald-900 underline underline-offset-2"><span>{{ $asset->label ?: $asset->media?->original_name_safe }}</span><span class="text-sm text-slate-600">PDF · {{ number_format(($asset->media?->size_bytes ?? 0) / 1024, 0) }} KB</span></a></li>@endforeach</ul></section>
                @endif
                @if ($revision->status === \App\Enums\PublicationStatus::RevisionRequired)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><h2 class="font-bold text-amber-950">Catatan revisi</h2><p class="mt-1 text-sm text-amber-950">{{ $revisionNote ?: 'Lihat riwayat aktivitas untuk rincian catatan.' }}</p></div>
                @endif
            </div>
        </article>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="announcement-history-title">
            <h2 id="announcement-history-title" class="text-xl font-bold text-slate-950">Riwayat aktivitas</h2>
            @if ($history->isNotEmpty())
                <ol class="mt-4 divide-y divide-slate-200">
                    @foreach ($history as $event)
                        @php $eventLabel = ['announcement.created' => 'Pengumuman dibuat', 'announcement.updated' => 'Draf diperbarui', 'announcement.revision_updated' => 'Revisi diperbarui', 'announcement.submitted_for_review' => 'Diajukan untuk review', 'announcement.revision_requested' => 'Dikembalikan untuk revisi', 'announcement.published' => 'Revisi diterbitkan', 'announcement.published_directly' => 'Diterbitkan langsung', 'announcement.archived' => 'Diarsipkan', 'announcement.reopened_as_draft' => 'Arsip dibuka kembali', 'announcement.cover_uploaded' => 'Gambar utama ditambahkan', 'announcement.cover_removed' => 'Gambar utama dihapus', 'announcement.attachment_uploaded' => 'Lampiran ditambahkan', 'announcement.attachment_removed' => 'Lampiran dihapus'][$event->action] ?? 'Aktivitas diperbarui'; @endphp
                        <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3"><span class="font-medium text-slate-800">{{ $eventLabel }}</span><span class="text-sm text-slate-600">{{ $event->actor?->name ?? 'Sistem' }} · {{ $event->created_at?->translatedFormat('d M Y, H:i') }}</span></li>
                    @endforeach
                </ol>
            @else
                <p class="mt-3 text-sm text-slate-600">Belum ada aktivitas yang tercatat.</p>
            @endif
        </section>
        @if ($canReview)
            <section id="review" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-6">
                <form method="POST" action="{{ route('admin.announcements.request-revision', $announcement) }}" class="space-y-3">@csrf<label for="note" class="block text-sm font-semibold">Catatan untuk revisi <span class="text-red-700">*</span></label><textarea id="note" name="note" rows="4" maxlength="2000" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></textarea>@error('note')<p class="text-sm text-red-700">{{ $message }}</p>@enderror<button class="min-h-11 rounded-lg border border-amber-700 px-4 py-2 font-semibold text-amber-950 hover:bg-amber-50">Kembalikan untuk revisi</button></form>
                @if ($canPublish)<form method="POST" action="{{ route('admin.announcements.publish', $announcement) }}" class="flex items-end" onsubmit="return window.confirm('Terbitkan pengumuman ini?')">@csrf<button class="min-h-11 rounded-lg bg-emerald-800 px-5 py-2 font-semibold text-white hover:bg-emerald-900">Terbitkan pengumuman</button></form>@endif
            </section>
        @elseif ($canPublish)
            <form method="POST" action="{{ route('admin.announcements.publish', $announcement) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" onsubmit="return window.confirm('Terbitkan pengumuman ini sekarang?')">@csrf<button class="min-h-11 rounded-lg bg-emerald-800 px-5 py-2 font-semibold text-white hover:bg-emerald-900">Terbitkan pengumuman</button></form>
        @endif
        @if ($canArchive)
            <form method="POST" action="{{ route('admin.announcements.archive', $announcement) }}" onsubmit="return window.confirm('Arsipkan pengumuman ini? Pengunjung tidak lagi dapat membukanya.')" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">@csrf<button class="min-h-11 rounded-lg border border-slate-400 px-4 py-2 font-semibold text-slate-800">Arsipkan pengumuman</button></form>
        @endif
        @if ($canReopen)
            <form method="POST" action="{{ route('admin.announcements.reopen', $announcement) }}" onsubmit="return window.confirm('Buka kembali arsip ini sebagai draf?')" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">@csrf<button class="min-h-11 rounded-lg border border-emerald-800 px-4 py-2 font-semibold text-emerald-900">Buka kembali sebagai draf</button></form>
        @endif
    </div>
@endsection