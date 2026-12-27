<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskPinController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/tasks/{id}/pin', [TaskPinController::class, 'store']);
    Route::delete('/tasks/{id}/pin', [TaskPinController::class, 'destroy']);
    Route::apiResource('/tasks', TaskController::class);
});
