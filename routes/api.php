<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('auth.register');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('auth.login');

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('auth.logout');

    // Soft-deleted tasks. Declared before apiResource so `trashed` is not
    // captured as a `{task}` wildcard. `withTrashed()` lets route model
    // binding resolve records the default global scope would hide.
    Route::get('/tasks/trashed', [TaskController::class, 'trashed'])
        ->name('tasks.trashed');

    Route::patch('/tasks/{task}/restore', [TaskController::class, 'restore'])
        ->withTrashed()
        ->name('tasks.restore');

    Route::delete('/tasks/{task}/force', [TaskController::class, 'forceDestroy'])
        ->withTrashed()
        ->name('tasks.force-destroy');

    Route::apiResource('tasks', TaskController::class);
});
