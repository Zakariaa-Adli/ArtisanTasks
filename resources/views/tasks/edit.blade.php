
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Task - TaskFlow</title>
</head>
<body>

    <h1>Edit Task</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('tasks.update', $task) }}" method="POST">
        @csrf
        @method('PUT')

        <label>Title</label>
        <input
            type="text"
            name="title"
            value="{{ old('title', $task->title) }}"
            required
        >

        <label>Description</label>
        <textarea name="description">{{ old('description', $task->description) }}</textarea>

        <label>Status</label>
        <select name="status">
            <option value="pending" @selected(old('status', $task->status) === 'pending')>Pending</option>
            <option value="in_progress" @selected(old('status', $task->status) === 'in_progress')>In Progress</option>
            <option value="completed" @selected(old('status', $task->status) === 'completed')>Completed</option>
        </select>

        <label>Priority</label>
        <select name="priority">
            <option value="low" @selected(old('priority', $task->priority) === 'low')>Low</option>
            <option value="medium" @selected(old('priority', $task->priority) === 'medium')>Medium</option>
            <option value="high" @selected(old('priority', $task->priority) === 'high')>High</option>
        </select>

        <label>Due Date</label>
        <input
            type="date"
            name="due_date"
            value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"
        >

        <button type="submit">Update Task</button>
    </form>

    <a href="{{ route('tasks.index') }}">Back to Tasks</a>

</body>
</html>
