@extends('layouts.admin')

@section('title', 'Kelola Agenda')
@section('page-heading', 'Agenda')
@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="text-sm font-semibold text-brand-green">Kegiatan desa</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Daftar agenda</h1><p class="mt-2 text-slate-600">Kelola jadwal kegiatan, review, dan publikasi agenda.</p></div>
            @if ($canCreate)<a href="{{ route('admin.agendas.create') }}" class="inline-flex min-h-12 items-center rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white hover:bg-emerald-900">Tambah agenda</a>@endif
        </div>
        <form method="GET" action="{{ route('admin.agendas.index') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2"><label for="search" class="mb-1 block text-sm font-semibold">Cari judul atau lokasi</label><input id="search" name="search" type="search" value="{{ request('search') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="Kata pencarian"></div>
            <div><label for="status" class="mb-1 block text-sm font-semibold">Status</label><select id="status" name="status" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ ['draft' => 'Draft', 'pending_review' => 'Menunggu review', 'revision_required' => 'Perlu revisi', 'published' => 'Diterbitkan', 'archived' => 'Diarsipkan'][$status->value] }}</option>@endforeach</select></div>
            <div><label for="date_from" class="mb-1 block text-sm font-semibold">Kegiatan dari</label><input id="date_from" name="date_from" type="date" value="{{ request('date_from') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            <div><label for="date_to" class="mb-1 block text-sm font-semibold">Sampai</label><input id="date_to" name="date_to" type="date" value="{{ request('date_to') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            <div class="flex items-end gap-2"><button class="min-h-11 rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white">Terapkan filter</button><a href="{{ route('admin.agendas.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-4 py-2 font-semibold">Reset</a></div>
        </form>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar agenda">
            <div class="overflow-x-auto"><table class="min-w-[900px] w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Agenda</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Tanggal kegiatan</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Lokasi</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Penulis</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Diperbarui</th><th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($agendas as $agenda)
                        <tr class="align-top"><td class="max-w-sm px-4 py-4"><p class="font-semibold text-slate-900">{{ $agenda->title ?: 'Tanpa judul' }}</p><p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($agenda->body ?? ''), 120) }}</p></td><td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{{ $agenda->starts_at?->translatedFormat('d M Y, H:i') ?? '—' }}<span class="block text-xs text-slate-500">s.d. {{ $agenda->ends_at?->translatedFormat('d M Y, H:i') ?? '—' }}</span></td><td class="max-w-xs px-4 py-4 text-sm text-slate-700">{{ $agenda->location ?: '—' }}</td><td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{{ $agenda->author?->name ?? '—' }}</td><td class="whitespace-nowrap px-4 py-4"><x-admin.status-badge :status="$agenda->display_status" /></td><td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{{ $agenda->updated_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                            <td class="px-4 py-4"><div class="flex flex-wrap gap-2"><a href="{{ route('admin.agendas.show', $agenda) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Detail</a>
                                @if (in_array($agenda->display_status, ['draft', 'revision_required', 'published'], true))<a href="{{ route('admin.agendas.edit', $agenda) }}" class="inline-flex min-h-10 items-center rounded-lg border border-emerald-800 px-3 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-50">{{ $agenda->display_status === 'published' ? 'Buat revisi' : 'Ubah draf' }}</a>@endif
                                @if ($canReview && $agenda->display_status === 'pending_review')<a href="{{ route('admin.agendas.show', $agenda) }}#review" class="inline-flex min-h-10 items-center rounded-lg bg-emerald-800 px-3 py-2 text-sm font-semibold text-white">Tinjau</a>@endif
                                @if ($canReview && $agenda->display_status === 'archived')<form method="POST" action="{{ route('admin.agendas.reopen', $agenda) }}" onsubmit="return window.confirm('Buka kembali agenda sebagai draf?')">@csrf<button type="submit" class="min-h-10 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">Buka kembali</button></form>@endif
                            </div></td></tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12"><x-admin.empty-state title="Belum ada agenda" description="Belum ada agenda kegiatan yang tersimpan." /></td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $agendas->links() }}</div>
        </section>
    </div>
@endsection