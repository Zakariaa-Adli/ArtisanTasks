@props(['status'])

@php
    $styles = [
        'pending' => 'bg-amber-100 text-amber-800 ring-amber-600/20',
        'in_progress' => 'bg-blue-100 text-blue-800 ring-blue-600/20',
        'completed' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
    ];
    $labels = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ' . ($styles[$status] ?? 'bg-slate-100 text-slate-700 ring-slate-500/20')]) }}>
    {{ $labels[$status] ?? ucfirst(str_replace('_', ' ', (string) $status)) }}
</span>
