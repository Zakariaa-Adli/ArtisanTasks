<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Details - TaskFlow</title>
</head>
<body>

    <h1>Task Details</h1>

    <a href="{{ route('tasks.index') }}">Back to Tasks List</a>

    <article>
        <h2>{{ $task->title }}</h2>

        <p><strong>Description:</strong> {{ $task->description ?? 'No description' }}</p>
        <p><strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $task->status)) }}</p>
        <p><strong>Priority:</strong> {{ ucfirst($task->priority) }}</p>

        @if ($task->due_date)
            <p><strong>Due Date:</strong> {{ $task->due_date->format('Y-m-d') }}</p>
        @else
            <p><strong>Due Date:</strong> Not set</p>
        @endif

        <p><strong>Created:</strong> {{ $task->created_at->format('Y-m-d H:i') }}</p>
    </article>

    <a href="{{ route('tasks.edit', $task) }}">Edit this task</a>

</body>
</html>