@extends('layouts.public')

@section('title', $news->title.' | Portal Digital Desa Jambu')

@section('content')
    <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}#berita" class="font-semibold text-brand-green hover:underline">&larr; Kembali ke Beranda</a>
        <header class="mt-6">
            @if ($news->category)<p class="font-semibold text-brand-green">{{ $news->category->name }}</p>@endif
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">{{ $news->title }}</h1>
            <p class="mt-4 text-sm text-slate-600">{{ $news->published_at->translatedFormat('d F Y') }} @if ($news->author)<span aria-hidden="true"> · </span>{{ $news->author->name }}@endif</p>
        </header>
        @if ($news->coverMedia)
            <figure class="mt-8 overflow-hidden rounded-2xl bg-emerald-50">
                <img src="{{ route('media.public-image', $news->coverMedia) }}" alt="{{ $news->coverMedia->alt_text ?? '' }}" class="max-h-[32rem] w-full object-cover">
                @if ($news->coverMedia->caption)<figcaption class="px-4 py-3 text-sm text-slate-600">{{ $news->coverMedia->caption }}</figcaption>@endif
            </figure>
        @endif
        <div class="mt-8 whitespace-pre-line leading-8 text-slate-800">{{ $news->body }}</div>
    </article>
@endsection