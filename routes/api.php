<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

// Public: POST /api/login (rate-limited in the controller).
Route::post('login', [AuthController::class, 'login']);

// Protected: every route below requires a valid Sanctum bearer token.
Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::apiResource('tasks', TaskController::class);
});
