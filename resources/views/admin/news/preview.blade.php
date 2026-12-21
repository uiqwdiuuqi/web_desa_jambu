@extends('layouts.admin')

@section('title', 'Pratinjau Berita')
@section('page-heading', 'Berita')
@section('content')
<div style="max-width:900px;margin:0 auto;padding:40px 24px;">
        <a href="{{ route('admin.news.index') }}"
           style="color:#1d4ed8;font-weight:600;text-decoration:none;">
            &larr; Kembali ke daftar berita
        </a>

        <article style="margin-top:20px;padding:32px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;">
            <p style="color:#475569;font-size:14px;">
                Pratinjau internal — berita ini belum tentu sudah diterbitkan.
            </p>

                        @if ($news->coverMedia)
                <img
                    src="{{ route('admin.news.cover-image', $news) }}"
                    alt="{{ $news->coverMedia->alt_text ?? '' }}"
                    style="display:block;max-width:100%;max-height:480px;margin:24px 0;object-fit:contain;border-radius:10px;"
                >
                @if ($news->coverMedia->caption)
                    <p style="margin-top:-16px;color:#475569;font-size:14px;">
                        {{ $news->coverMedia->caption }}
                    </p>
                @endif
            @endif
<h1 style="margin-top:16px;font-size:32px;">
                {{ $news->title }}
            </h1>

            <p style="color:#475569;font-size:14px;">
                Penulis: {{ $news->author?->name ?? '—' }}
                · Kategori: {{ $news->category?->name ?? 'Tanpa kategori' }}
            </p>

            <div style="margin-top:32px;white-space:pre-wrap;line-height:1.8;">
                {{ $news->body }}
            </div>
        </article>
@endsection
