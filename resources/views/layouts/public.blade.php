<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal informasi dan layanan Desa Jambu.">
    <style>[x-cloak] { display: none !important; }</style>
    <title>@yield('title', 'Portal Digital Desa Jambu')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-emerald-950 focus:shadow-lg">Lewati ke konten utama</a>

    @include('components.site.header')

    <main id="konten-utama">
        @yield('content')
    </main>

    @include('components.site.footer')
</body>
</html>