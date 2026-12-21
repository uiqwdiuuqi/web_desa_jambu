@extends('layouts.public')

@section('title', $gallery->title.' | Galeri Desa Jambu')

@section('content')
    <article class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <a href="{{ url('/galeri') }}" class="inline-flex min-h-11 items-center font-semibold text-emerald-800 underline">← Kembali ke galeri</a>
        <header class="mt-5 border-b border-slate-200 pb-6">
            <p class="font-semibold text-emerald-800">Dokumentasi desa</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-950 sm:text-4xl">{{ $gallery->title }}</h1>
            @if ($gallery->description)
                <p class="mt-4 max-w-3xl whitespace-pre-line leading-8 text-slate-700">{{ $gallery->description }}</p>
            @endif
        </header>
        <div class="mt-8">
            @if (count($images))
                <x-gallery-lightbox :images="$images" />
            @else
                <p class="rounded-2xl bg-slate-50 p-6 text-slate-700">Belum ada foto dalam galeri ini.</p>
            @endif
        </div>
    </article>
@endsection
