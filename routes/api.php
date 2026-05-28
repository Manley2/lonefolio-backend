<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::post('/me/avatar', [AuthController::class, 'updateAvatar']);
    Route::patch('/me/role', [AuthController::class, 'updateRole']);
    Route::get('/system-status', [AuthController::class, 'getSystemStatus']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Admin-only routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/users', [AuthController::class, 'adminGetUsers']);
        Route::patch('/admin/users/{user}/role', [AuthController::class, 'adminUpdateUserRole']);
    });
});
