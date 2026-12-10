<?php

namespace App\Http\Controllers;

class TaskController extends Controller
{
    public function index()
    {
        $tasks = [
            'Learn PHP',
            'Understand Laravel',
            'Build TaskFlow'
        ];

        return view('tasks.index', [
            'tasks' => $tasks
        ]);
    }
}
