<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'TaskFlow'))</title>

    @fonts

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-white">
        Skip to main content
    </a>

    <div class="lg:pl-64">
        {{-- Sidebar: static on desktop, hidden behind a toggle on mobile --}}
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-64 -translate-x-full flex-col border-r border-slate-200 bg-white lg:flex lg:translate-x-0" aria-label="TaskFlow navigation">
            <div class="flex h-16 items-center gap-3 border-b border-slate-200 px-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white" aria-hidden="true">TF</span>
                <span class="text-base font-semibold tracking-tight">TaskFlow</span>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm" aria-label="Primary">
                <a href="{{ route('tasks.index') }}" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2 font-medium',
                    'bg-indigo-50 text-indigo-700' => request()->routeIs('tasks.index'),
                    'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('tasks.index'),
                ]) @if(request()->routeIs('tasks.index')) aria-current="page" @endif>
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                    Dashboard
                </a>

                <a href="{{ route('tasks.create') }}" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2 font-medium',
                    'bg-indigo-50 text-indigo-700' => request()->routeIs('tasks.create'),
                    'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('tasks.create'),
                ]) @if(request()->routeIs('tasks.create')) aria-current="page" @endif>
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    New Task
                </a>
            </nav>

            <p class="border-t border-slate-200 px-5 py-4 text-xs text-slate-500">TaskFlow &middot; Batch 3 foundation</p>
        </aside>

        {{-- Top header --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" data-sidebar-toggle aria-expanded="false" aria-controls="sidebar" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-indigo-600 lg:hidden">
                <span class="sr-only">Open navigation menu</span>
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            </button>

            <p class="text-sm font-medium text-slate-700" aria-hidden="true">@yield('page-title', 'Dashboard')</p>

            @auth
                <div class="ml-auto flex items-center gap-3">
                    <span class="hidden text-sm font-medium text-slate-600 md:block" title="Signed in as {{ auth()->user()->email }}">{{ auth()->user()->name }}</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Log out</button>
                    </form>
                </div>
            @endauth

            <a href="{{ route('tasks.create') }}" class="{{ auth()->check() ? '' : 'ml-auto ' }}inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 sm:px-4">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                <span class="hidden sm:inline">New Task</span><span class="sm:hidden">New</span>
            </a>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            @if (session('success'))
                <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
