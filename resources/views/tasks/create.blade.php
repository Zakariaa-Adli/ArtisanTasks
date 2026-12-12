@extends('layouts.app')

@section('title', 'Create Task · ' . config('app.name', 'TaskFlow'))
@section('page-title', 'Create Task')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Create New Task</h1>
        <p class="mt-1 text-sm text-slate-500">Add a new task and organize your work.</p>
    </div>

    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @include('tasks.partials.task-form', [
            'task' => null,
            'formAction' => route('tasks.store'),
            'isEdit' => false,
            'submitLabel' => 'Save Task',
        ])
    </div>
@endsection
