@extends('layouts.admin')

@section('title', 'Ubah Pengguna')
@section('page-heading', 'Pengguna')
@section('content')

<div class="mx-auto max-w-4xl px-6 py-10">
        <a href="{{ route('admin.users.index') }}"
           class="text-sm font-semibold text-blue-700 hover:underline">
            &larr; Kembali ke daftar akun
        </a>

        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-2xl font-bold">Perbarui data pengguna</h2>

            @if ($errors->any())
                <div class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST"
                  action="{{ route('admin.users.update', $user) }}"
                  class="mt-6 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="mb-1 block text-sm font-medium">Nama</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        required
                        maxlength="255"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        maxlength="255"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >
                    @error('email')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium">
                        Kata sandi baru
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        minlength="12"
                        autocomplete="new-password"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >
                    <p class="mt-1 text-sm text-slate-600">
                        Kosongkan jika kata sandi tidak ingin diubah.
                    </p>
                    @error('password')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium">
                        Konfirmasi kata sandi baru
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        minlength="12"
                        autocomplete="new-password"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5"
                    >
                </div>

                <fieldset>
                    <legend class="text-sm font-medium">Role akun</legend>
                    <p class="mt-1 text-sm text-slate-600">Pilih minimal satu role.</p>

                    <div class="mt-3 space-y-3">
                        @php
                            $selectedRoles = old('roles', $user->roles->pluck('slug')->all());
                        @endphp

                        @foreach ($roles as $role)
                            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
                                <input
                                    type="checkbox"
                                    name="roles[]"
                                    value="{{ $role->slug }}"
                                    @checked(in_array($role->slug, $selectedRoles, true))
                                    class="mt-1"
                                >
                                <span>
                                    <span class="block font-medium">{{ $role->name }}</span>
                                    <span class="block text-sm text-slate-600">{{ $role->slug }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('roles')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="flex flex-wrap gap-3 pt-2">
                    <button
                        type="submit"
                        style="padding:11px 18px;border:0;border-radius:8px;background:#166534;color:#fff;font-weight:600;cursor:pointer;"
                    >
                        Simpan perubahan
                    </button>

                    <a href="{{ route('admin.users.index') }}"
                       class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold">
                        Batal
                    </a>
                </div>
            </form>
        </section>
@endsection
