<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\InternalAdvisorController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // User management (executives only)
    Route::middleware('executive')->group(function () {
        Route::apiResource('users', UserController::class);
    });

    // Team management (executives only)
    Route::middleware('executive')->group(function () {
        Route::apiResource('teams', TeamController::class);
        Route::post('/teams/{team}/assign-user', [TeamController::class, 'assignUser']);
        Route::delete('/teams/{team}/remove-user/{user}', [TeamController::class, 'removeUser']);
    });

    // Project management
    Route::apiResource('projects', ProjectController::class);
    Route::middleware('executive')->group(function () {
        Route::post('/projects/{project}/assign-teams', [ProjectController::class, 'assignTeams']);
    });

    // Internal advisor management (executives only)
    Route::middleware('executive')->group(function () {
        Route::post('/projects/{project}/internal-advisors', [InternalAdvisorController::class, 'store']);
        Route::delete('/projects/{project}/internal-advisors/{user}', [InternalAdvisorController::class, 'destroy']);
        Route::get('/projects/{project}/internal-advisors', [InternalAdvisorController::class, 'index']);
    });

    // Review management
    Route::apiResource('reviews', ReviewController::class);
});
