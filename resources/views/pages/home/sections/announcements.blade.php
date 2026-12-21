@if ($announcements->isNotEmpty())
    <section id="pengumuman" aria-labelledby="announcements-title" class="bg-emerald-50 py-14 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4"><div class="max-w-2xl"><p class="font-semibold text-brand-green">Pemberitahuan resmi</p><h2 id="announcements-title" class="mt-2 text-3xl font-bold text-slate-950">Pengumuman terbaru</h2><p class="mt-3 leading-7 text-slate-700">Informasi yang sudah ditinjau dan diterbitkan untuk masyarakat.</p></div><a href="{{ route('public.announcements.index') }}" class="inline-flex min-h-11 items-center font-semibold text-emerald-900 underline underline-offset-4">Semua pengumuman</a></div>
            <div class="mt-7 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($announcements as $announcement)
                    @php $snapshot = $announcement->publishedRevision->snapshot ?? []; $cover = $announcement->publishedRevision->announcementMedia->firstWhere('kind', 'cover'); @endphp
                    <article class="overflow-hidden rounded-2xl border border-emerald-900/10 bg-white shadow-sm">@if ($cover?->media)<img src="{{ route('public.announcements.file', [$announcement->slug, $cover]) }}" alt="{{ $cover->media->alt_text ?? '' }}" loading="lazy" class="aspect-[16/9] w-full object-cover">@else<div class="flex aspect-[16/9] items-end bg-gradient-to-br from-emerald-950 to-emerald-600 p-5 text-sm font-semibold text-white">Portal Digital Desa Jambu</div>@endif<div class="p-5"><p class="text-sm text-slate-600">{{ $announcement->published_at?->translatedFormat('d F Y') }}</p><h3 class="mt-2 text-lg font-bold text-slate-950">{{ $snapshot['title'] ?? $announcement->title }}</h3><p class="mt-2 leading-6 text-slate-700">{{ $snapshot['summary'] ?? $announcement->summary }}</p><a href="{{ route('public.announcements.show', $announcement->slug) }}" class="mt-4 inline-flex min-h-11 items-center font-semibold text-emerald-800 hover:underline">Baca pengumuman <span class="sr-only">: {{ $snapshot['title'] ?? $announcement->title }}</span></a></div></article>
                @endforeach
            </div>
        </div>
    </section>
@endif