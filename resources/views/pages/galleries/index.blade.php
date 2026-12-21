@extends('layouts.public')

@section('title', 'Galeri Desa | Portal Digital Desa Jambu')

@section('content')
    <section class="bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="font-semibold text-emerald-800">Dokumentasi desa</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-950 sm:text-4xl">Galeri Desa</h1>
            <p class="mt-4 max-w-3xl leading-7 text-slate-700">Dokumentasi kegiatan dan informasi visual Desa Jambu.</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($galleries->isNotEmpty())
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($galleries as $gallery)
                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            @if ($gallery->thumbnail_url)
                                <img src="{{ $gallery->thumbnail_url }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            @else
                                <div class="flex aspect-[4/3] items-center justify-center bg-slate-100 text-slate-600">Tanpa foto sampul</div>
                            @endif
                            <div class="p-5">
                                <p class="text-sm text-slate-600">{{ $gallery->items_count }} foto</p>
                                <h2 class="mt-2 text-xl font-bold text-slate-950">{{ $gallery->title }}</h2>
                                <p class="mt-3 text-slate-700">{{ \Illuminate\Support\Str::limit($gallery->description ?? '', 160) }}</p>
                                <a href="{{ url('/galeri/'.$gallery->id) }}" class="mt-4 inline-flex min-h-11 items-center font-semibold text-emerald-800 underline">Lihat galeri <span class="sr-only">{{ $gallery->title }}</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-8">{{ $galleries->links() }}</div>
            @else
                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6 text-slate-700">Belum ada galeri yang diterbitkan.</p>
            @endif
        </div>
    </section>
@endsection
