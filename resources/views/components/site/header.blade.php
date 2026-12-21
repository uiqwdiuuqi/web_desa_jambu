<header class="border-b border-emerald-950/10 bg-white">
    <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-5 px-4 py-4 sm:px-6 lg:px-8" x-data="{ mobileMenuOpen: false }">
        <a href="{{ route('home') }}" class="shrink-0 rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-700" aria-label="Portal Digital Desa Jambu, beranda">
            <span class="block text-sm font-semibold text-emerald-800">Portal Digital</span>
            <span class="block text-xl font-bold tracking-tight text-slate-950">Desa Jambu</span>
        </a>

        <nav aria-label="Navigasi utama" class="hidden items-center gap-7 text-sm font-medium text-slate-700 md:flex">
            <a href="{{ route('home') }}" class="hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">Beranda</a>
            <a href="{{ route('home') }}#profil" class="hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">Profil</a>
            <a href="{{ route('public.services.index') }}" class="hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">Informasi Layanan</a>
            <a href="{{ route('home') }}#berita" class="hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">Berita</a>
            <a href="{{ route('public.announcements.index') }}" class="hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">Pengumuman</a>
            <a href="{{ route('public.agendas.index') }}" class="hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">Agenda</a>
            <a href="{{ route('home') }}#kontak" class="hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">Kontak</a>
        </nav>

        <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 md:hidden" @click="mobileMenuOpen = ! mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()" aria-controls="public-mobile-nav">
            <span x-text="mobileMenuOpen ? 'Tutup' : 'Menu'"></span>
        </button>

        <nav id="public-mobile-nav" x-cloak x-show="mobileMenuOpen" x-transition class="absolute inset-x-0 top-full z-30 border-b border-slate-200 bg-white p-4 shadow-lg md:hidden" aria-label="Navigasi utama mobile">
            <div class="mx-auto grid max-w-7xl gap-1">
                <a @click="mobileMenuOpen = false" href="{{ route('home') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-emerald-50">Beranda</a>
                <a @click="mobileMenuOpen = false" href="{{ route('home') }}#profil" class="rounded-lg px-3 py-3 font-medium hover:bg-emerald-50">Profil</a>
                <a @click="mobileMenuOpen = false" href="{{ route('public.services.index') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-emerald-50">Informasi Layanan</a>
                <a @click="mobileMenuOpen = false" href="{{ route('home') }}#berita" class="rounded-lg px-3 py-3 font-medium hover:bg-emerald-50">Berita</a>
                <a @click="mobileMenuOpen = false" href="{{ route('public.announcements.index') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-emerald-50">Pengumuman</a>
                <a @click="mobileMenuOpen = false" href="{{ route('public.agendas.index') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-emerald-50">Agenda</a>
                <a @click="mobileMenuOpen = false" href="{{ route('home') }}#kontak" class="rounded-lg px-3 py-3 font-medium hover:bg-emerald-50">Kontak</a>
            </div>
        </nav>
    </div>
</header>