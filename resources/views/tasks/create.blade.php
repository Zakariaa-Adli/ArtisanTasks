
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Task - TaskFlow</title>
</head>
<body>

    <h1>Create New Task</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('tasks.store') }}" method="POST">
        @csrf

        <label>Title</label>
        <input
            type="text"
            name="title"
            value="{{ old('title') }}"
            required
        >

        <label>Description</label>
        <textarea name="description">{{ old('description') }}</textarea>

        <label>Status</label>
        <select name="status">
            <option value="pending">Pending</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
        </select>

        <label>Priority</label>
        <select name="priority">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
        </select>

        <label>Due Date</label>
        <input type="date" name="due_date" value="{{ old('due_date') }}">

        <button type="submit">Save Task</button>
    </form>

    <a href="{{ route('tasks.index') }}">Back to Tasks</a>

</body>
</html>
