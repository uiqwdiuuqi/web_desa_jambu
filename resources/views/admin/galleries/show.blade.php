@extends('layouts.admin')

@section('title', 'Detail Galeri')
@section('page-heading', 'Detail Galeri')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $indexUrl }}" class="inline-flex min-h-11 items-center font-semibold text-emerald-800 underline">← Kembali ke daftar galeri</a>
            @if (! empty($editUrl))
                <a href="{{ $editUrl }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 font-semibold">Ubah galeri</a>
            @endif
        </div>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-center gap-3">
                <x-admin.status-badge :status="$gallery->status" />
                <span class="text-sm text-slate-600">{{ $managerName }}</span>
            </div>
            <h1 class="mt-4 text-3xl font-bold text-slate-950">{{ $gallery->title }}</h1>
            @if ($gallery->description)
                <p class="mt-3 whitespace-pre-line leading-7 text-slate-700">{{ $gallery->description }}</p>
            @endif
        </section>
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-slate-950">Pratinjau foto</h2>
            @if (count($photos))
                <x-gallery-lightbox :images="$photos" />
            @else
                <p class="rounded-xl bg-slate-50 p-5 text-slate-600">Belum ada foto dalam galeri.</p>
            @endif
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-bold text-slate-950">Riwayat aktivitas</h2>
            @if (count($history))
                <ol class="mt-4 divide-y divide-slate-200">
                    @foreach ($history as $event)
                        <li class="flex flex-wrap justify-between gap-2 py-3">
                            <span>{{ $event['label'] }}</span>
                            <span class="text-sm text-slate-600">{{ $event['actor'] }} · {{ $event['date'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-3 text-slate-600">Belum ada aktivitas yang tercatat.</p>
            @endif
        </section>
        @if (count($revisions))
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-xl font-bold text-slate-950">Riwayat revisi</h2>
                <ul class="mt-4 space-y-2">
                    @foreach ($revisions as $revision)
                        <li class="flex items-center gap-3">
                            <span>Revisi {{ $revision->revision_number }}</span>
                            <x-admin.status-badge :status="$revision->status" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
