@props([
    'title' => 'No tasks yet',
    'message' => 'Tasks you create will appear here.',
])

<div {{ $attributes->merge(['class' => 'px-6 py-14 text-center']) }}>
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600" aria-hidden="true">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 16.5h3.75M15.75 12h-.008M9 21H5.64a2.25 2.25 0 0 1-2.25-2.25V5.64a2.25 2.25 0 0 1 2.25-2.25h12.72a2.25 2.25 0 0 1 2.25 2.25v13.11" /></svg>
    </span>
    <h3 class="mt-4 text-base font-semibold text-slate-900">{{ $title }}</h3>
    <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">{{ $message }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
