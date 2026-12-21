@extends('layouts.admin')

@section('title', 'Buat Pengumuman')
@section('page-heading', 'Pengumuman')
@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.announcements.index') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-green hover:underline">← Kembali ke daftar pengumuman</a>
    </div>
    @include('admin.announcements._form', ['announcement' => null, 'revision' => null, 'mode' => 'create'])
@endsection