@extends('layouts.admin')

@section('title', $pageTitle)
@section('page-heading', $pageTitle)

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <a href="{{ $indexUrl }}" class="inline-flex min-h-11 items-center font-semibold text-emerald-800 underline">← Kembali ke daftar galeri</a>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-slate-950">{{ $pageTitle }}</h1>
            <p class="mt-2 text-slate-600">Lengkapi informasi galeri dan susun foto.</p>
            <div class="mt-6">
                @include('admin.galleries._form')
            </div>
        </section>
    </div>
@endsection
