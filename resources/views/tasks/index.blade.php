
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TaskFlow</title>
</head>
<body>
    <h1>TaskFlow</h1>
    <h2>My Tasks</h2>

    <ul> 
        @foreach($tasks as $task) 
        <li>{{ $task }}</li>
        @endforeach   
    </ul>
</body>
</html>
