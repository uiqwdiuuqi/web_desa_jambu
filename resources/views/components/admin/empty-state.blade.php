@props(['title', 'description'])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6']) }}>
    <p class="font-semibold text-slate-900">{{ $title }}</p>
    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p>
</div>