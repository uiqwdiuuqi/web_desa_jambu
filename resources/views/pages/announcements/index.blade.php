@extends('layouts.public')

@section('title', 'Pengumuman Desa Jambu')
@section('content')
    <section class="bg-emerald-950 py-14 text-white sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><p class="font-semibold text-emerald-200">Informasi resmi desa</p><h1 class="mt-2 text-3xl font-bold sm:text-4xl">Pengumuman Desa Jambu</h1><p class="mt-4 max-w-2xl leading-7 text-emerald-50">Pemberitahuan yang telah ditinjau dan diterbitkan untuk masyarakat.</p></div>
    </section>
    <section class="bg-slate-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($announcements->isNotEmpty())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($announcements as $announcement)
                        @php
                            $snapshot = $announcement->publishedRevision->snapshot ?? [];
                            $cover = $announcement->publishedRevision->announcementMedia->firstWhere('kind', 'cover');
                        @endphp
                        <article class="flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            @if ($cover?->media)<img src="{{ route('public.announcements.file', [$announcement->slug, $cover]) }}" alt="{{ $cover->media->alt_text ?? '' }}" loading="lazy" class="aspect-[16/9] w-full object-cover">@else<div class="flex aspect-[16/9] items-end bg-gradient-to-br from-emerald-950 to-emerald-600 p-5 text-sm font-semibold text-white">Portal Digital Desa Jambu</div>@endif
                            <div class="flex flex-1 flex-col p-5"><p class="text-sm text-slate-600">{{ $announcement->published_at?->translatedFormat('d F Y') }}</p><h2 class="mt-2 text-xl font-bold text-slate-950">{{ $snapshot['title'] ?? $announcement->title }}</h2><p class="mt-3 flex-1 leading-6 text-slate-700">{{ $snapshot['summary'] ?? $announcement->summary }}</p><a href="{{ route('public.announcements.show', $announcement->slug) }}" class="mt-5 inline-flex min-h-11 items-center font-semibold text-emerald-800 hover:underline">Baca pengumuman <span class="sr-only">: {{ $snapshot['title'] ?? $announcement->title }}</span></a></div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-8">{{ $announcements->links() }}</div>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-slate-700">Belum ada pengumuman yang diterbitkan.</div>
            @endif
        </div>
    </section>
@endsection