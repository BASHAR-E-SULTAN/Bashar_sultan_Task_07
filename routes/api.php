<?php

use App\Http\Controllers\Api\Admin\PermissionController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\RolePermissionController;
use App\Http\Controllers\Api\Admin\UserRoleController;
use App\Http\Controllers\Api\Auth\AuthController;
use Illuminate\Support\Facades\Route;

// ---------- Auth ----------
Route::prefix('auth')->group(function () {
    // Public routes
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Routes that need a valid token
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// ---------- Roles and permissions management ----------
// Every route needs a valid token AND its own permission (not a role name).
Route::middleware('auth:api')->prefix('admin')->group(function () {
    Route::get('permissions', [PermissionController::class, 'index'])
        ->middleware('permission:permissions.view');

    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('permission:roles.view');
    Route::post('roles', [RoleController::class, 'store'])
        ->middleware('permission:roles.create');
    Route::put('roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('permission:roles.delete');

    Route::get('roles/{role}/permissions', [RolePermissionController::class, 'index'])
        ->middleware('permission:roles.view');
    Route::post('roles/{role}/permissions', [RolePermissionController::class, 'add'])
        ->middleware('permission:roles.permissions.add');
    Route::delete('roles/{role}/permissions', [RolePermissionController::class, 'revoke'])
        ->middleware('permission:roles.permissions.revoke');

    Route::put('users/{user}/role', [UserRoleController::class, 'assign'])
        ->middleware('permission:users.assign-role');
});
