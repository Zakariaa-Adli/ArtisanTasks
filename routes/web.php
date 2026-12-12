<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;

Route::get('/', function () {
    return redirect()->route('tasks.index');
});

// Task routes require authentication (guests are redirected to login).
// NOTE (Batch 6 boundary): tasks are still shared between all authenticated
// users. Per-user ownership arrives in Batch 7.
Route::resource('tasks', TaskController::class)->middleware('auth');

require __DIR__.'/auth.php';
