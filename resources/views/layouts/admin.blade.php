<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>[x-cloak] { display: none !important; }</style>
    <title>@yield('title', 'Dashboard Admin') — Portal Digital Desa Jambu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900" x-data="{ menuOpen: false }">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="hidden bg-emerald-950 text-white lg:flex lg:flex-col">
            <a href="{{ route('admin.dashboard') }}" class="border-b border-white/10 px-6 py-6 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white">
                <span class="block text-sm text-emerald-200">Portal Digital</span>
                <span class="mt-1 block text-xl font-bold">Desa Jambu</span>
                <span class="mt-3 block text-xs text-emerald-200">Administrasi desa</span>
            </a>
            <nav aria-label="Navigasi admin" class="flex-1 space-y-1 px-3 py-5">
                <a href="{{ route('admin.dashboard') }}" @class(['flex gap-3 rounded-lg px-3 py-2.5 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-white', 'bg-emerald-800 text-white' => request()->routeIs('admin.dashboard'), 'text-emerald-100 hover:bg-white/10' => ! request()->routeIs('admin.dashboard')])>
                    <span aria-hidden="true">▦</span> Dashboard
                </a>
                <a href="{{ route('admin.news.index') }}" @class(['flex gap-3 rounded-lg px-3 py-2.5 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-white', 'bg-emerald-800 text-white' => request()->routeIs('admin.news.*'), 'text-emerald-100 hover:bg-white/10' => ! request()->routeIs('admin.news.*')])>
                    <span aria-hidden="true">▤</span> Berita
                </a>
                <a href="{{ route('admin.announcements.index') }}" @class(['flex gap-3 rounded-lg px-3 py-2.5 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-white', 'bg-emerald-800 text-white' => request()->routeIs('admin.announcements.*'), 'text-emerald-100 hover:bg-white/10' => ! request()->routeIs('admin.announcements.*')])>
                    <span aria-hidden="true">▧</span> Pengumuman
                </a>
                <a href="{{ route('admin.services.index') }}" @class(['flex gap-3 rounded-lg px-3 py-2.5 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-white', 'bg-emerald-800 text-white' => request()->routeIs('admin.services.*'), 'text-emerald-100 hover:bg-white/10' => ! request()->routeIs('admin.services.*')])>
                    <span aria-hidden="true">▧</span> Pelayanan
                </a>
                <a href="{{ route('admin.agendas.index') }}" @class(['flex gap-3 rounded-lg px-3 py-2.5 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-white', 'bg-emerald-800 text-white' => request()->routeIs('admin.agendas.*'), 'text-emerald-100 hover:bg-white/10' => ! request()->routeIs('admin.agendas.*')])>
                    <span aria-hidden="true">◷</span> Agenda
                </a>
                @if (auth()->user()->roles()->where('slug', \App\Models\Role::SUPER_ADMIN)->exists())
                    <a href="{{ route('admin.users.index') }}" @class(['flex gap-3 rounded-lg px-3 py-2.5 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-white', 'bg-emerald-800 text-white' => request()->routeIs('admin.users.*'), 'text-emerald-100 hover:bg-white/10' => ! request()->routeIs('admin.users.*')])>
                        <span aria-hidden="true">♙</span> Pengguna
                    </a>
                @endif
            </nav>
            <div class="border-t border-white/10 px-6 py-4 text-xs text-emerald-200">Akses diberikan sesuai role akun.</div>
        </aside>

        <div class="min-w-0">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div class="flex min-h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold lg:hidden" @click="menuOpen = ! menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="admin-mobile-nav">
                            <span x-text="menuOpen ? 'Tutup menu' : 'Menu'"></span>
                        </button>
                        <div>
                            <p class="text-xs text-slate-500">Portal Digital Desa Jambu</p>
                            <p class="font-semibold">@yield('page-heading', 'Dashboard')</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-semibold">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-800 px-4 py-2.5 font-semibold text-white hover:bg-emerald-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800">Keluar</button>
                        </form>
                    </div>
                </div>
                <nav id="admin-mobile-nav" aria-label="Navigasi admin mobile" x-cloak x-show="menuOpen" x-transition class="space-y-1 border-t border-slate-200 bg-white p-3 lg:hidden">
                    <a href="{{ route('admin.dashboard') }}" class="block rounded-lg px-3 py-2 font-medium hover:bg-emerald-50">Dashboard</a>
                    <a href="{{ route('admin.news.index') }}" class="block rounded-lg px-3 py-2 font-medium hover:bg-emerald-50">Berita</a>
                    <a href="{{ route('admin.announcements.index') }}" class="block rounded-lg px-3 py-2 font-medium hover:bg-emerald-50">Pengumuman</a>
                    <a href="{{ route('admin.services.index') }}" class="block rounded-lg px-3 py-2 font-medium hover:bg-emerald-50">Pelayanan</a>
                    <a href="{{ route('admin.agendas.index') }}" class="block rounded-lg px-3 py-2 font-medium hover:bg-emerald-50">Agenda</a>
                    @if (auth()->user()->roles()->where('slug', \App\Models\Role::SUPER_ADMIN)->exists())
                        <a href="{{ route('admin.users.index') }}" class="block rounded-lg px-3 py-2 font-medium hover:bg-emerald-50">Pengguna</a>
                    @endif
                </nav>
            </header>
            <main id="konten-utama" class="mx-auto w-full max-w-[90rem] p-4 sm:p-6 lg:p-8">
                @if (session('status'))
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>