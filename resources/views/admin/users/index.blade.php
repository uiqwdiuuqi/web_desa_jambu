@extends('layouts.admin')

@section('title', 'Kelola Pengguna')
@section('page-heading', 'Pengguna')
@section('content')

<div class="mx-auto max-w-7xl px-6 py-10">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold">Daftar akun perangkat desa</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Kelola akun dan role pengguna. Akun dinonaktifkan tidak dihapus.
                </p>
            </div>

            <a href="{{ route('admin.users.create') }}"
               class="rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900">
                Tambah akun
            </a>
        </div>
@if ($errors->has('status'))
            <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                {{ $errors->first('status') }}
            </div>
        @endif

        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Email</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Role</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-600">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-600">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-200">
                    @forelse ($users as $user)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4 text-sm font-medium">
                                {{ $user->name }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ $user->email }}
                            </td>
                            <td class="px-5 py-4 text-sm">
                                {{ $user->roles->pluck('name')->implode(', ') ?: 'Belum memiliki role' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm">
                                @if ($user->is_active)
                                    <span class="rounded-full bg-green-100 px-3 py-1 font-medium text-green-800">
                                        Aktif
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-200 px-3 py-1 font-medium text-slate-700">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.users.edit', $user) }}"
                                       class="font-semibold text-blue-700 hover:underline">
                                        Ubah
                                    </a>

                                    @if (auth()->id() !== $user->id)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.users.toggle-status', $user) }}"
                                            onsubmit="return confirm('Yakin ingin mengubah status akun ini?')"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                style="padding:8px 12px;border:0;border-radius:7px;background:{{ $user->is_active ? '#b91c1c' : '#166534' }};color:#fff;font-weight:600;cursor:pointer;"
                                            >
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-600">
                                Belum ada akun pengguna.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <div class="mt-5">
            {{ $users->links() }}
        </div>
@endsection
