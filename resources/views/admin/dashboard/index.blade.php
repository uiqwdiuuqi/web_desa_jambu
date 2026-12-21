@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-heading', 'Ringkasan')

@section('content')
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-semibold text-emerald-800">Dashboard</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight">Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="mt-2 text-slate-600">Ringkasan berdasarkan data yang tersimpan di sistem.</p>
        </div>
        <a href="{{ route('admin.news.index') }}" class="rounded-lg bg-emerald-800 px-4 py-3 font-semibold text-white hover:bg-emerald-900">Kelola berita</a>
    </div>

    <section aria-label="Statistik sistem" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([['Pengguna', $statistics['users'], 'Jumlah akun tercatat'], ['Pengguna aktif', $statistics['active_users'], 'Akun yang dapat masuk'], ['Berita', $statistics['news'], 'Semua status berita'], ['Berita diterbitkan', $statistics['published_news'], 'Tampil untuk publik'], ['Menunggu review', $statistics['pending_reviews'], 'Revisi menunggu keputusan']] as [$label, $value, $description])

            <x-admin.stat-card :label="$label" :value="$value" :description="$description" />

        @endforeach
    </section>

    <section class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.8fr)]">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div><h2 class="font-semibold">Aktivitas terbaru</h2><p class="mt-1 text-sm text-slate-600">Catatan tindakan administratif.</p></div>
            </div>
            @if ($recentActivity->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentActivity as $activity)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <div><p class="font-medium">{{ str_replace('.', ' · ', $activity->action) }}</p><p class="mt-1 text-sm text-slate-600">{{ $activity->actor?->name ?? 'Sistem' }}</p></div>
                            <time class="text-sm text-slate-500" datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->translatedFormat('d M Y, H:i') }}</time>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="p-6 text-slate-600">Belum ada aktivitas yang tercatat.</p>
            @endif
        </div>
        <aside class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
            <h2 class="font-semibold text-emerald-950">Pemeriksaan berita</h2>
            <p class="mt-2 text-sm leading-6 text-emerald-900">Gunakan daftar berita untuk meninjau kiriman Editor, mengembalikan revisi, atau menerbitkan konten sesuai kewenangan role.</p>
            <a href="{{ route('admin.news.index') }}" class="mt-5 inline-flex font-semibold text-emerald-950 underline underline-offset-4">Buka daftar berita</a>
        </aside>
    </section>
@endsection