@extends('layouts.app')

@section('title', $task->title . ' · ' . config('app.name', 'TaskFlow'))
@section('page-title', 'Task Details')

@section('content')
    <article class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <header>
            <h1 class="break-words text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ $task->title }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-status-badge :status="$task->status" />
                <x-priority-badge :priority="$task->priority" />
            </div>
        </header>

        <section aria-labelledby="description-heading" class="mt-8">
            <h2 id="description-heading" class="text-sm font-semibold uppercase tracking-wide text-slate-500">Description</h2>
            @if (trim((string) $task->description) !== '')
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $task->description }}</p>
            @else
                <p class="mt-2 text-sm text-slate-400">No description</p>
            @endif
        </section>

        <section aria-labelledby="details-heading" class="mt-8">
            <h2 id="details-heading" class="text-sm font-semibold uppercase tracking-wide text-slate-500">Details</h2>
            <dl class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Status</dt>
                    <dd class="mt-1"><x-status-badge :status="$task->status" /></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Priority</dt>
                    <dd class="mt-1"><x-priority-badge :priority="$task->priority" /></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Due Date</dt>
                    <dd class="mt-1 text-sm text-slate-700">
                        @if ($task->due_date)
                            <time datetime="{{ $task->due_date->format('Y-m-d') }}">{{ $task->due_date->format('Y-m-d') }}</time>
                        @else
                            <span class="text-slate-400">Not set</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Created</dt>
                    <dd class="mt-1 text-sm text-slate-700"><time datetime="{{ $task->created_at->toIso8601String() }}">{{ $task->created_at->format('Y-m-d H:i') }}</time></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Updated</dt>
                    <dd class="mt-1 text-sm text-slate-700"><time datetime="{{ $task->updated_at->toIso8601String() }}">{{ $task->updated_at->format('Y-m-d H:i') }}</time></dd>
                </div>
            </dl>
        </section>

        <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
            <a href="{{ route('tasks.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Back to Tasks</a>
            <a href="{{ route('tasks.edit', $task) }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Edit Task</a>
        </div>
    </article>
@endsection
