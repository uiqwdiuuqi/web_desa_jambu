@props(['status'])
@php
    $status = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $labels = ['draft' => ['Draft', 'bg-slate-100 text-slate-800'], 'pending_review' => ['Menunggu review', 'bg-amber-100 text-amber-900'], 'revision_required' => ['Perlu revisi', 'bg-orange-100 text-orange-900'], 'published' => ['Diterbitkan', 'bg-emerald-100 text-emerald-900'], 'archived' => ['Diarsipkan', 'bg-slate-200 text-slate-700']];
    [$label, $classes] = $labels[$status] ?? [$status, 'bg-slate-100 text-slate-800'];
@endphp
<span {{ $attributes->class(['inline-flex rounded-full px-3 py-1 text-xs font-semibold', $classes]) }}>{{ $label }}</span>