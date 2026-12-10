
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TaskFlow</title>
</head>
<body>

    <h1>TaskFlow</h1>
    <h2>My Tasks</h2>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <a href="{{ route('tasks.create') }}">Add New Task</a>

    @forelse ($tasks as $task)
        <article>
            <h3>{{ $task->title }}</h3>

            <p>{{ $task->description }}</p>
            <p>Status: {{ $task->status }}</p>
            <p>Priority: {{ $task->priority }}</p>

            @if ($task->due_date)
                <p>Due: {{ $task->due_date->format('Y-m-d') }}</p>
            @endif

            <a href="{{ route('tasks.edit', $task) }}">Edit</a>

            <form action="{{ route('tasks.destroy', $task) }}" method="POST">
                @csrf
                @method('DELETE')

                <button type="submit">Delete</button>
            </form>
        </article>
    @empty
        <p>No tasks available yet.</p>
    @endforelse

</body>
</html>
