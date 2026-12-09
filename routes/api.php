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
use App\Http\Controllers\Api\Clinic\AppointmentActionController;
use App\Http\Controllers\Api\Clinic\AppointmentController;
use App\Http\Controllers\Api\Clinic\DoctorAppointmentController;
use App\Http\Controllers\Api\Clinic\DoctorController;
use App\Http\Controllers\Api\Clinic\DoctorSlotController;
use App\Http\Controllers\Api\Clinic\MedicalRecordController;
use App\Http\Controllers\Api\Clinic\PatientController;
use App\Http\Controllers\Api\Clinic\PatientRestrictionController;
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

// ---------- Specialties, doctors, slots, patients, appointments and medical records ----------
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

    // Patients: reception and admin see all, a patient sees only himself
    Route::get('patients', [PatientController::class, 'index'])
        ->middleware('permission:patients.view');
    Route::post('patients', [PatientController::class, 'store'])
        ->middleware('permission:patients.create');
    Route::post('patients/{patient}/unrestrict', [PatientRestrictionController::class, 'unrestrict'])
        ->middleware('permission:patients.unrestrict');

    // Appointments. "appointments/mine" must stay before any "appointments/{id}" route.
    // The pipe means: the user needs at least ONE of the two permissions.
    Route::post('appointments', [AppointmentController::class, 'store'])
        ->middleware('permission:appointments.book-own|appointments.book-for-patient');
    Route::get('appointments/mine', [AppointmentController::class, 'mine'])
        ->middleware('permission:appointments.view-own');
    Route::get('appointments', [AppointmentController::class, 'index'])
        ->middleware('permission:appointments.view-all');
    Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])
        ->middleware('permission:appointments.view-own|appointments.view-all|appointments.view-schedule');

    // Appointment life cycle. Each route has a permission, and AppointmentPolicy checks the ownership.
    Route::post('appointments/{appointment}/confirm', [AppointmentActionController::class, 'confirm'])
        ->middleware('permission:appointments.confirm');
    Route::post('appointments/{appointment}/cancel', [AppointmentActionController::class, 'cancel'])
        ->middleware('permission:appointments.cancel-own|appointments.cancel-any');
    Route::post('appointments/{appointment}/check-in', [AppointmentActionController::class, 'checkIn'])
        ->middleware('permission:appointments.check-in');
    Route::post('appointments/{appointment}/no-show', [AppointmentActionController::class, 'noShow'])
        ->middleware('permission:appointments.mark-no-show');

    // Doctor: ONLY his own appointments (the doctor is found from the token)
    Route::get('doctor/appointments', [DoctorAppointmentController::class, 'index'])
        ->middleware('permission:appointments.view-schedule');

    // Medical records: permission on the route + MedicalRecordPolicy in the controller
    Route::get('appointments/{appointment}/medical-record', [MedicalRecordController::class, 'show'])
        ->middleware('permission:medical-records.view');
    Route::post('appointments/{appointment}/medical-record', [MedicalRecordController::class, 'store'])
        ->middleware('permission:medical-records.write');
    Route::put('appointments/{appointment}/medical-record', [MedicalRecordController::class, 'update'])
        ->middleware('permission:medical-records.write');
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
