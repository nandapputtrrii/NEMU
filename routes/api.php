<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ItemController;
use Illuminate\Support\Facades\Route;

// Public: tanpa token
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Protected: wajib Authorization: Bearer <token>
Route::middleware('auth:api')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/items', [ItemController::class, 'index']);
    Route::get('/items/{id}', [ItemController::class, 'show'])->whereNumber('id');
    Route::post('/items', [ItemController::class, 'store']);
    Route::put('/items/{id}', [ItemController::class, 'update'])->whereNumber('id');
    Route::delete('/items/{id}', [ItemController::class, 'destroy'])->whereNumber('id');
});
