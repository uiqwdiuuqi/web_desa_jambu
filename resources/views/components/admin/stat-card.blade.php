@props(['label', 'value', 'description'])
<article {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
    <p class="mt-3 text-3xl font-bold text-slate-950">{{ number_format((int) $value, 0, ',', '.') }}</p>
    <p class="mt-2 text-xs text-slate-500">{{ $description }}</p>
</article>