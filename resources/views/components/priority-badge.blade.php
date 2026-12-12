@props(['priority'])

@php
    $styles = [
        'low' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        'medium' => 'bg-indigo-100 text-indigo-800 ring-indigo-600/20',
        'high' => 'bg-rose-100 text-rose-800 ring-rose-600/20',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ' . ($styles[$priority] ?? 'bg-slate-100 text-slate-700 ring-slate-500/20')]) }}>
    {{ ucfirst((string) $priority) }}
</span>
