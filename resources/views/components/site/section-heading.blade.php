@props(['eyebrow' => null, 'title', 'description' => null])
<div {{ $attributes }}>
    @if ($eyebrow)<p class="font-semibold text-brand-green">{{ $eyebrow }}</p>@endif
    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $title }}</h2>
    @if ($description)<p class="mt-3 leading-7 text-slate-700">{{ $description }}</p>@endif
</div>