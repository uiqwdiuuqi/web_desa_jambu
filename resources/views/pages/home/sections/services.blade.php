<section id="layanan" aria-labelledby="services-title" class="bg-blue-50 py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <p class="font-semibold text-blue-700">Pelayanan masyarakat</p>
                <h2 id="services-title" class="mt-2 text-3xl font-bold text-slate-900">Informasi Layanan</h2>
                <p class="mt-4 leading-7 text-slate-700">Persyaratan dan tata cara mengurus layanan secara langsung, berdasarkan informasi yang telah diterbitkan.</p>
            </div>
            <a href="{{ route('public.services.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-blue-800 px-4 py-2 font-semibold text-blue-900 hover:bg-blue-100">Semua layanan</a>
        </div>
        @if ($services->isNotEmpty())
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <article class="flex h-full flex-col rounded-2xl border border-blue-100 bg-white p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-slate-900">{{ $service->title }}</h3>
                        <p class="mt-3 flex-1 leading-7 text-slate-600">{{ $service->summary ?: 'Ringkasan belum tersedia.' }}</p>
                        <a href="{{ route('public.services.show', $service) }}" class="mt-5 inline-flex min-h-10 items-center font-semibold text-blue-800 underline underline-offset-4">Persyaratan dan prosedur</a>
                    </article>
                @endforeach
            </div>
        @else
            <p class="mt-8 rounded-xl border border-blue-100 bg-white p-6 text-slate-700">Belum ada informasi layanan yang diterbitkan.</p>
        @endif
    </div>
</section>