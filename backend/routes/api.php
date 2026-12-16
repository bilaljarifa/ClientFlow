<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\RequireActiveFreelancer;
use Illuminate\Support\Facades\Route;

Route::pattern('client', '[0-9]+');

Route::post('login', [SessionController::class, 'store'])->middleware('throttle:5,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [SessionController::class, 'destroy']);
    Route::apiResource('clients', ClientController::class)
        ->middleware(RequireActiveFreelancer::class);
});
