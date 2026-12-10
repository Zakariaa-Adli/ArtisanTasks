<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/tasks', [TaskController::class, 'index']);

Route::get('/about', function () {
    return view('about.about');
});

Route::get('/', function(){
    return view('tasks.index');
});
