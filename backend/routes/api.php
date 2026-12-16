<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TaskController;
use App\Http\Middleware\RequireActiveFreelancer;
use Illuminate\Support\Facades\Route;

Route::pattern('client', '[0-9]+');
Route::pattern('project', '[0-9]+');
Route::pattern('task', '[0-9]+');

Route::post('login', [SessionController::class, 'store'])->middleware('throttle:5,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [SessionController::class, 'destroy']);
    Route::middleware(RequireActiveFreelancer::class)->group(function () {
        Route::apiResource('clients', ClientController::class);
        Route::apiResource('clients.projects', ProjectController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::prefix('clients/{client}/projects/{project}/tasks')->group(function () {
            Route::get('/', [TaskController::class, 'index']);
            Route::post('/', [TaskController::class, 'store']);
            Route::patch('{task}/move', [TaskController::class, 'move']);
        });
    });
});
