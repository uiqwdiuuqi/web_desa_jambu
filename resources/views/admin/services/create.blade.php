@extends('layouts.admin')
@section('title', 'Tambah Layanan')
@section('page-heading', 'Tambah Layanan')
@section('content')
<div class="mx-auto max-w-5xl space-y-5"><a href="{{ route('admin.services.index') }}" class="inline-flex min-h-10 items-center font-semibold text-emerald-800 underline">← Kembali ke daftar layanan</a><div><h1 class="text-3xl font-bold">Tambah informasi layanan</h1><p class="mt-2 text-slate-600">Tidak ada layanan yang otomatis diterbitkan. Gunakan data yang telah dikonfirmasi.</p></div>@include('admin.services._form', ['service' => new \App\Models\Service, 'documents' => [], 'canPublish' => \Illuminate\Support\Facades\Gate::allows('publishNew', \App\Models\Service::class)])</div>
@endsection