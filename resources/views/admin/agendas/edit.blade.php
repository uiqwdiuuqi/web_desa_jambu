@extends('layouts.admin')
@section('title', 'Ubah Agenda')
@section('page-heading', 'Agenda')
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3"><a href="{{ route('admin.agendas.index') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-green hover:underline">← Kembali ke daftar agenda</a><a href="{{ route('admin.agendas.show', $agenda) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold">Pratinjau</a></div>
    @include('admin.agendas._form', ['agenda' => $agenda, 'revision' => $revision, 'mode' => 'edit'])
@endsection