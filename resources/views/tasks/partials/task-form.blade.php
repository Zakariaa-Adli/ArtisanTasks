@php
    // Shared by tasks.create and tasks.edit. Variables:
    // $task (Task|null), $formAction (string), $isEdit (bool), $submitLabel (string)
    $task = $task ?? null;
    $formAction = $formAction ?? '#';
    $isEdit = $isEdit ?? false;
    $submitLabel = $submitLabel ?? 'Save Task';

    $titleValue = old('title', $task?->title ?? '');
    $descriptionValue = old('description', $task?->description ?? '');
    $statusValue = old('status', $task?->status ?? 'pending');
    $priorityValue = old('priority', $task?->priority ?? 'medium');
    $dueDateValue = old('due_date', $task?->due_date?->format('Y-m-d') ?? '');

    $inputClass = 'w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-600/20';
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
        <p class="font-semibold text-red-800">Please fix the following errors:</p>
        <ul class="mt-2 list-disc list-inside text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $formAction }}" method="POST" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="title" class="mb-2 block text-sm font-medium text-slate-700">
            Title <span class="text-red-500" aria-hidden="true">*</span>
        </label>
        <input type="text" id="title" name="title" value="{{ $titleValue }}" maxlength="255"
            required aria-invalid="@error('title') true @else false @enderror" aria-describedby="title-hint title-error"
            placeholder="Enter task title"
            class="{{ $inputClass }} @error('title') border-red-500 @enderror">
        <p id="title-hint" class="mt-2 text-xs text-slate-400">Maximum 255 characters.</p>
        @error('title')<p id="title-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description" class="mb-2 block text-sm font-medium text-slate-700">Description</label>
        <textarea id="description" name="description" rows="4" placeholder="Describe your task..."
            aria-invalid="@error('description') true @else false @enderror" aria-describedby="description-error"
            class="{{ $inputClass }} @error('description') border-red-500 @enderror">{{ $descriptionValue }}</textarea>
        @error('description')<p id="description-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <label for="status" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
            <select id="status" name="status" aria-invalid="@error('status') true @else false @enderror" aria-describedby="status-error"
                class="{{ $inputClass }} bg-white @error('status') border-red-500 @enderror">
                <option value="pending" @selected($statusValue === 'pending')>Pending</option>
                <option value="in_progress" @selected($statusValue === 'in_progress')>In Progress</option>
                <option value="completed" @selected($statusValue === 'completed')>Completed</option>
            </select>
            @error('status')<p id="status-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="priority" class="mb-2 block text-sm font-medium text-slate-700">Priority</label>
            <select id="priority" name="priority" aria-invalid="@error('priority') true @else false @enderror" aria-describedby="priority-error"
                class="{{ $inputClass }} bg-white @error('priority') border-red-500 @enderror">
                <option value="low" @selected($priorityValue === 'low')>Low</option>
                <option value="medium" @selected($priorityValue === 'medium')>Medium</option>
                <option value="high" @selected($priorityValue === 'high')>High</option>
            </select>
            @error('priority')<p id="priority-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="due_date" class="mb-2 block text-sm font-medium text-slate-700">Due Date</label>
        <input type="date" id="due_date" name="due_date" value="{{ $dueDateValue }}"
            aria-invalid="@error('due_date') true @else false @enderror" aria-describedby="due-date-hint due_date-error"
            class="{{ $inputClass }} @error('due_date') border-red-500 @enderror">
        <p id="due-date-hint" class="mt-2 text-xs text-slate-400">Optional — choose when this task should be completed.</p>
        @error('due_date')<p id="due_date-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
        <a href="{{ route('tasks.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Cancel</a>
        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">{{ $submitLabel }}</button>
    </div>
</form>
