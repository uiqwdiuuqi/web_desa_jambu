@extends('layouts.admin')
@section('title', 'Buat Agenda')
@section('page-heading', 'Agenda')
@section('content')
    <div class="mb-6"><a href="{{ route('admin.agendas.index') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-green hover:underline">← Kembali ke daftar agenda</a></div>
    @include('admin.agendas._form', ['agenda' => null, 'revision' => null, 'mode' => 'create'])
@endsection