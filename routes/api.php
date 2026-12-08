<?php

use App\Http\Controllers\Api\Admin\DoctorManagementController;
use App\Http\Controllers\Api\Admin\DoctorScheduleController;
use App\Http\Controllers\Api\Admin\DoctorSpecialtyController;
use App\Http\Controllers\Api\Admin\PermissionController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\RolePermissionController;
use App\Http\Controllers\Api\Admin\SpecialtyManagementController;
use App\Http\Controllers\Api\Admin\UserRoleController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Clinic\DoctorController;
use App\Http\Controllers\Api\Clinic\DoctorSlotController;
use App\Http\Controllers\Api\Clinic\SpecialtyController;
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

// ---------- Specialties, doctors and slots (for every logged-in user) ----------
Route::middleware('auth:api')->group(function () {
    Route::get('specialties', [SpecialtyController::class, 'index'])
        ->middleware('permission:specialties.view');

    Route::get('doctors', [DoctorController::class, 'index'])
        ->middleware('permission:doctors.view');
    Route::get('doctors/{doctor}', [DoctorController::class, 'show'])
        ->middleware('permission:doctors.view');

    // Free time slots of a doctor on a given day: ?date=YYYY-MM-DD
    Route::get('doctors/{doctor}/slots', [DoctorSlotController::class, 'index'])
        ->middleware('permission:slots.view');
});

// ---------- Admin area ----------
// Every route needs a valid token AND its own permission (not a role name).
Route::middleware('auth:api')->prefix('admin')->group(function () {

    // Roles and permissions management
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

    // Specialties management
    Route::post('specialties', [SpecialtyManagementController::class, 'store'])
        ->middleware('permission:specialties.manage');
    Route::put('specialties/{specialty}', [SpecialtyManagementController::class, 'update'])
        ->middleware('permission:specialties.manage');
    Route::delete('specialties/{specialty}', [SpecialtyManagementController::class, 'destroy'])
        ->middleware('permission:specialties.manage');

    // Doctors management
    Route::post('doctors', [DoctorManagementController::class, 'store'])
        ->middleware('permission:doctors.manage');
    Route::put('doctors/{doctor}', [DoctorManagementController::class, 'update'])
        ->middleware('permission:doctors.manage');
    Route::delete('doctors/{doctor}', [DoctorManagementController::class, 'destroy'])
        ->middleware('permission:doctors.manage');

    Route::put('doctors/{doctor}/specialties', [DoctorSpecialtyController::class, 'sync'])
        ->middleware('permission:doctors.sync-specialties');
    Route::put('doctors/{doctor}/schedule', [DoctorScheduleController::class, 'update'])
        ->middleware('permission:doctors.manage-schedule');
});
