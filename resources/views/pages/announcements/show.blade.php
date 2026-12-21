@extends('layouts.public')

@section('title', ($snapshot['title'] ?? $announcement->title).' | Pengumuman Desa Jambu')
@section('content')
    @php
        $revision = $announcement->publishedRevision;
        $cover = $revision->announcementMedia->firstWhere('kind', 'cover');
        $attachments = $revision->announcementMedia->where('kind', 'attachment');
        $bodyHtml = \Illuminate\Support\Str::markdown((string) ($snapshot['body'] ?? ''), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    @endphp
    <article class="bg-white py-10 sm:py-16">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <a href="{{ route('public.announcements.index') }}" class="inline-flex min-h-11 items-center font-semibold text-emerald-800 hover:underline">← Semua pengumuman</a>
            <header class="mt-6"><p class="text-sm font-semibold text-emerald-800">Pengumuman Desa Jambu</p><h1 class="mt-2 text-3xl font-bold leading-tight text-slate-950 sm:text-4xl">{{ $snapshot['title'] ?? $announcement->title }}</h1><p class="mt-4 text-lg leading-7 text-slate-700">{{ $snapshot['summary'] ?? $announcement->summary }}</p><p class="mt-4 text-sm text-slate-600">Diterbitkan {{ $announcement->published_at?->translatedFormat('d F Y, H:i') }}</p></header>
            @if ($cover?->media)<figure class="mt-8 overflow-hidden rounded-2xl border border-slate-200"><img src="{{ route('public.announcements.file', [$announcement->slug, $cover]) }}" alt="{{ $cover->media->alt_text ?? '' }}" class="max-h-[34rem] w-full object-cover">@if ($cover->media->caption)<figcaption class="px-4 py-3 text-sm text-slate-600">{{ $cover->media->caption }}</figcaption>@endif</figure>@endif
            <div class="announcement-body mt-8 space-y-4 text-base leading-8 text-slate-800 [&_h1]:mt-8 [&_h1]:text-3xl [&_h1]:font-bold [&_h2]:mt-7 [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:mt-6 [&_h3]:text-xl [&_h3]:font-semibold [&_p]:mb-4 [&_ul]:my-4 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-6 [&_ol]:my-4 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:pl-6 [&_a]:font-semibold [&_a]:text-emerald-800 [&_a]:underline [&_strong]:font-bold">{!! $bodyHtml !!}</div>
            @if ($attachments->isNotEmpty())
                <section class="mt-10 border-t border-slate-200 pt-7" aria-labelledby="attachments-heading"><h2 id="attachments-heading" class="text-2xl font-bold text-slate-950">Lampiran dokumen</h2><ul class="mt-4 divide-y divide-slate-200 rounded-2xl border border-slate-200">@foreach ($attachments as $asset)@if ($asset->media)<li><a href="{{ route('public.announcements.file', [$announcement->slug, $asset]) }}" class="flex min-h-16 flex-wrap items-center justify-between gap-2 px-4 py-4 font-semibold text-emerald-900 hover:bg-emerald-50"><span>{{ $asset->label ?: $asset->media->original_name_safe }}</span><span class="text-sm font-normal text-slate-600">Unduh PDF · {{ number_format($asset->media->size_bytes / 1024, 0) }} KB</span></a></li>@endif @endforeach</ul></section>
            @endif
        </div>
    </article>
@endsection