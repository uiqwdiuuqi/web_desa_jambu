@extends('layouts.admin')

@section('title', 'Ubah Pengumuman')
@section('page-heading', 'Pengumuman')
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.announcements.index') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-green hover:underline">← Kembali ke daftar pengumuman</a>
        <a href="{{ route('admin.announcements.show', $announcement) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-800 hover:bg-slate-50">Pratinjau</a>
    </div>
    @include('admin.announcements._form', ['announcement' => $announcement, 'revision' => $revision, 'mode' => 'edit'])
@endsection