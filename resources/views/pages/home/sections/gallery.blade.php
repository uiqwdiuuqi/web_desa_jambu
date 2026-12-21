@if ($galleryHighlights->isNotEmpty())
    <section id="galeri" aria-labelledby="gallery-title" class="bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="font-semibold text-brand-green">Dokumentasi desa</p>
                <h2 id="gallery-title" class="mt-2 text-3xl font-bold text-slate-900">{{ $gallerySection['title'] }}</h2>
                @if ($gallerySection['description'])
                    <p class="mt-4 leading-7 text-slate-700">{{ $gallerySection['description'] }}</p>
                @endif
            </div>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($galleryHighlights as $highlight)
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <img src="{{ $highlight['src'] }}" alt="{{ $highlight['alt'] ?? '' }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        <div class="p-4">
                            <h3 class="font-semibold text-emerald-900">{{ $highlight['title'] }}</h3>
                            @if (Route::has('public.galleries.show'))
                                <a href="{{ route('public.galleries.show', $highlight['gallery_id']) }}" class="mt-2 inline-flex font-semibold text-emerald-800 underline">Lihat galeri</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if (Route::has('public.galleries.index'))
                <a href="{{ route('public.galleries.index') }}" class="mt-6 inline-flex min-h-11 items-center font-semibold text-emerald-800 underline">Lihat semua galeri</a>
            @endif
        </div>
    </section>
@endif
