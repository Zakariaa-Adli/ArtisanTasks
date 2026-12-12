@extends('layouts.app')

@section('title', 'Tasks · ' . config('app.name', 'TaskFlow'))
@section('page-title', 'Dashboard')

@section('content')
    @php
        // Global statistics come from TaskController@index (aggregate query
        // over ALL tasks) and never change with search/filter/sort/pagination.
        $totalTasks = $stats['total'];
        $pendingTasks = $stats['pending'];
        $inProgressTasks = $stats['in_progress'];
        $completedTasks = $stats['completed'];
        $isFiltered = request()->filled('search') || request()->filled('status');

        // Sort link helper: toggles direction when clicking the active column,
        // and preserves search/status/per_page (page resets to 1).
        $sortLink = function (string $column, string $label) use ($sort, $direction) {
            $nextDirection = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
            $indicator = $sort === $column ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';
            $url = route('tasks.index', array_filter([
                'search' => request('search'),
                'status' => request('status'),
                'per_page' => request('per_page'),
                'sort' => $column,
                'direction' => $nextDirection,
            ], fn ($v) => $v !== null && $v !== ''));
            return '<a href="' . e($url) . '" class="hover:text-indigo-700 focus-visible:outline-2 focus-visible:outline-indigo-600">' . e($label . $indicator) . '</a>';
        };
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">My Tasks</h1>
            <p class="mt-1 text-sm text-slate-500">Track, search and manage your work in one place.</p>
        </div>
        <a href="{{ route('tasks.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Add New Task
        </a>
    </div>

    <section aria-label="Task summary" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Tasks" :value="$totalTasks" accent="indigo">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.008M3.75 12h.008M3.75 17.25h.008" /></svg>
        </x-stat-card>
        <x-stat-card label="Pending" :value="$pendingTasks" accent="amber">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
        </x-stat-card>
        <x-stat-card label="In Progress" :value="$inProgressTasks" accent="blue">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
        </x-stat-card>
        <x-stat-card label="Completed" :value="$completedTasks" accent="emerald">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
        </x-stat-card>
    </section>


    {{-- Search & filter (GET params: search, status, sort, direction, per_page) --}}
    <section aria-label="Search and filter tasks" class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form action="{{ route('tasks.index') }}" method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_200px_160px_auto_auto] md:items-end">
            <div>
                <label for="task-search" class="mb-1.5 block text-sm font-medium text-slate-700">Search tasks</label>
                <input id="task-search" type="search" name="search" placeholder="Search by title or description…"
                    value="{{ request('search') }}"
                    class="block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-600/20">
            </div>
            <div>
                <label for="task-status" class="mb-1.5 block text-sm font-medium text-slate-700">Status</label>
                <select id="task-status" name="status" class="block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-600/20">
                    <option value="">All statuses</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    <option value="in_progress" @selected(request('status') === 'in_progress')>In Progress</option>
                    <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                </select>
            </div>
            <div>
                <label for="task-sort" class="mb-1.5 block text-sm font-medium text-slate-700">Sort by</label>
                <select id="task-sort" name="sort" class="block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-600/20">
                    <option value="created_at" @selected($sort === 'created_at')>Newest first</option>
                    <option value="title" @selected($sort === 'title')>Title</option>
                    <option value="status" @selected($sort === 'status')>Status</option>
                    <option value="priority" @selected($sort === 'priority')>Priority</option>
                    <option value="due_date" @selected($sort === 'due_date')>Due date</option>
                </select>
            </div>
            <input type="hidden" name="direction" value="{{ $direction }}">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Search / Filter</button>
            <a href="{{ route('tasks.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-indigo-600">Clear</a>
        </form>
    </section>

    {{-- Task list: cards on mobile -- same data/actions as the table --}}
    <section aria-label="Tasks" class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @forelse ($tasks as $task)
            <article class="border-b border-slate-100 p-5 last:border-b-0 sm:hidden">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="min-w-0 text-base font-semibold text-slate-900">
                        <a href="{{ route('tasks.show', $task) }}" class="hover:text-indigo-700 focus-visible:outline-2 focus-visible:outline-indigo-600">{{ $task->title }}</a>
                    </h2>
                    <x-priority-badge :priority="$task->priority" />
                </div>
                @if ($task->description)
                    <p class="mt-1.5 line-clamp-2 text-sm text-slate-600">{{ $task->description }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$task->status" />
                    @if ($task->due_date)
                        <time datetime="{{ $task->due_date->format('Y-m-d') }}" class="text-xs font-medium text-slate-500">Due {{ $task->due_date->format('Y-m-d') }}</time>
                    @endif
                </div>
                <div class="mt-4 flex items-center gap-2">
                    <a href="{{ route('tasks.edit', $task) }}" class="inline-flex rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-indigo-600">Edit</a>
                    <form action="{{ route('tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('Delete this task?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Delete task: {{ $task->title }}" class="inline-flex rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-sm font-medium text-rose-700 hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-rose-600">Delete</button>
                    </form>
                </div>
            </article>
        @empty
            <x-empty-state :title="$isFiltered ? 'No tasks match your filters' : 'No tasks available yet'"
                :message="$isFiltered ? 'Try a different search term or status, or clear the filters.' : 'Create your first task and it will show up here.'">
                @if ($isFiltered)
                    <a href="{{ route('tasks.index') }}" class="inline-flex rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-indigo-600">Clear filters</a>
                @else
                    <a href="{{ route('tasks.create') }}" class="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Create a task</a>
                @endif
            </x-empty-state>
        @endforelse

        @if ($tasks->isNotEmpty())
            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <caption class="sr-only">All tasks with status, priority, due date and actions</caption>
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">{!! $sortLink('title', 'Task') !!}</th>
                            <th scope="col" class="px-4 py-3.5">{!! $sortLink('status', 'Status') !!}</th>
                            <th scope="col" class="px-4 py-3.5">{!! $sortLink('priority', 'Priority') !!}</th>
                            <th scope="col" class="px-4 py-3.5">{!! $sortLink('due_date', 'Due Date') !!}</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tasks as $task)
                            <tr class="align-middle hover:bg-slate-50/70">
                                <td class="max-w-md px-6 py-4">
                                    <a href="{{ route('tasks.show', $task) }}" class="font-semibold text-slate-900 hover:text-indigo-700 focus-visible:outline-2 focus-visible:outline-indigo-600">{{ $task->title }}</a>
                                    @if ($task->description)
                                        <p class="mt-0.5 line-clamp-1 text-slate-500">{{ $task->description }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4"><x-status-badge :status="$task->status" /></td>
                                <td class="px-4 py-4"><x-priority-badge :priority="$task->priority" /></td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                    @if ($task->due_date)
                                        <time datetime="{{ $task->due_date->format('Y-m-d') }}">{{ $task->due_date->format('Y-m-d') }}</time>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('tasks.edit', $task) }}" aria-label="Edit task: {{ $task->title }}" class="inline-flex rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-indigo-600">Edit</a>
                                        <form action="{{ route('tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('Delete this task?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Delete task: {{ $task->title }}" class="inline-flex rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 font-medium text-rose-700 hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-rose-600">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($tasks->total() > 0)
            <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:px-6">
                <p class="text-sm text-slate-500" aria-live="polite">
                    Showing {{ $tasks->firstItem() }}–{{ $tasks->lastItem() }} of {{ $tasks->total() }} tasks
                </p>
                <nav aria-label="Task pages">
                    {{ $tasks->links() }}
                </nav>
            </div>
        @endif
    </section>
@endsection
