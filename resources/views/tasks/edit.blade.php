@extends('layouts.app')

@section('title', 'Edit Task · ' . config('app.name', 'TaskFlow'))
@section('page-title', 'Edit Task')

@section('content')
    <div class="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Edit Task</h1>
            <p class="mt-1 truncate text-sm text-slate-500">{{ $task->title }}</p>
        </div>
        <a href="{{ route('tasks.show', $task) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">View Details</a>
    </div>

    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @include('tasks.partials.task-form', [
            'task' => $task,
            'formAction' => route('tasks.update', $task),
            'isEdit' => true,
            'submitLabel' => 'Update Task',
        ])
    </div>
@endsection
