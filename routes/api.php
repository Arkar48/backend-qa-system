<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\IdeaController;
use App\Http\Controllers\Api\VoteController;
use App\Http\Controllers\Api\DepartmentController;
use Illuminate\Support\Facades\Route;


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::post('/verify-reset-token', [AuthController::class, 'verifyResetToken']);
Route::post('/test-email', [AuthController::class, 'testEmail']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/ideas', [IdeaController::class, 'store']);
    Route::get('/ideas', [IdeaController::class, 'index']);
    Route::get('/ideas/{id}', [IdeaController::class, 'show']);

    Route::get('/ideas/{id}/comments', [CommentController::class, 'index']);
    Route::post('/ideas/{id}/comments', [CommentController::class, 'store']);

    Route::post('/vote', [VoteController::class, 'vote']);

    // Category CRUD
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    // Department CRUD
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::post('/departments', [DepartmentController::class, 'store']);
    Route::get('/departments/{id}', [DepartmentController::class, 'show']);
    Route::put('/departments/{id}', [DepartmentController::class, 'update']);
    Route::delete('/departments/{id}', [DepartmentController::class, 'destroy']);
});
