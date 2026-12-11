<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\RoleAssignmentController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
// Route::apiResource('departments', DepartmentController::class)
//     ->middleware(['auth:sanctum', EnsureUserIsActive::class])
//     ->only(['index', 'store', 'show', 'update', 'destroy']);

// Route::apiResource('users', UserController::class)
//     ->middleware(['auth:sanctum', EnsureUserIsActive::class])
//     ->only(['index', 'store', 'show', 'update', 'destroy']);

// Route::apiResource('roles', RolePermissionController::class)
//     ->middleware(['auth:sanctum', EnsureUserIsActive::class])
//     ->only(['index', 'store', 'show', 'update', 'destroy']);

// Group routes
Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
    Route::apiResource('departments', DepartmentController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::apiResource('users', UserController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::apiResource('roles', RoleController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::prefix('roles-assignment')->name('roles-assignment.')->group(function () {
        Route::post('{user}', [RoleAssignmentController::class, 'assign'])->name('assign');
        Route::patch('{user}', [RoleAssignmentController::class, 'update'])->name('update');
        Route::delete('{user}', [RoleAssignmentController::class, 'remove'])->name('remove');
    });
});
