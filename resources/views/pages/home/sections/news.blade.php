<section id="berita" aria-labelledby="news-title" class="bg-white py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="font-semibold text-brand-green">Informasi desa</p>
            <h2 id="news-title" class="mt-2 text-3xl font-bold text-slate-900">Berita Desa</h2>
            <p class="mt-4 leading-7 text-slate-700">Informasi yang sudah ditinjau dan diterbitkan oleh perangkat desa.</p>
        </div>
        @if ($news->isNotEmpty())
            <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($news as $item)
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @if ($item->coverMedia)
                            <img src="{{ route('media.public-image', $item->coverMedia) }}" alt="{{ $item->coverMedia->alt_text ?? '' }}" class="h-48 w-full object-cover">
                        @else
                            <div class="flex h-48 items-end bg-gradient-to-br from-emerald-900 via-emerald-700 to-green-500 p-5 text-sm font-medium text-white">Portal Digital Desa Jambu</div>
                        @endif
                        <div class="p-5">
                            <p class="text-sm text-slate-600">{{ $item->published_at?->translatedFormat('d F Y') }}</p>
                            <h3 class="mt-2 text-xl font-semibold text-slate-900">{{ $item->title }}</h3>
                            <p class="mt-3 leading-6 text-slate-700">{{ \Illuminate\Support\Str::limit(strip_tags($item->body ?? ''), 160) }}</p>
                            <a href="{{ route('public.news.show', $item) }}" class="mt-4 inline-flex font-semibold text-brand-green hover:underline">Baca berita <span class="sr-only">: {{ $item->title }}</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-slate-700">Belum ada berita yang diterbitkan.</div>
        @endif
    </div>
</section>