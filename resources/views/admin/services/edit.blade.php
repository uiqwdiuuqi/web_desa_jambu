@extends('layouts.admin')
@section('title', 'Ubah Layanan')
@section('page-heading', 'Ubah Layanan')
@section('content')
<div class="mx-auto max-w-5xl space-y-5"><a href="{{ route('admin.services.show', $service) }}" class="inline-flex min-h-10 items-center font-semibold text-emerald-800 underline">← Kembali ke detail layanan</a><div><h1 class="text-3xl font-bold">Ubah informasi layanan</h1>@if ($service->status->value === 'published')<p class="mt-2 text-slate-600">Perubahan disimpan sebagai revisi. Versi publik tetap aktif sampai revisi diterbitkan.</p>@else<p class="mt-2 text-slate-600">Simpan sebagai draf atau ajukan review setelah informasi siap.</p>@endif</div>@include('admin.services._form', ['canPublish' => \Illuminate\Support\Facades\Gate::allows('publish', $service)])</div>
@endsection