<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDoctorRequest;
use App\Http\Requests\Admin\UpdateDoctorRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Admin: create, update and delete doctors.
 */
class DoctorManagementController extends Controller
{
    /**
     * Creates the user account (role "doctor") and the doctor profile in one transaction.
     */
    public function store(StoreDoctorRequest $request): JsonResponse
    {
        $data = $request->validated();

        $doctor = DB::transaction(function () use ($data) {
            $user = User::create(Arr::only($data, ['name', 'email', 'phone', 'password']));
            $user->assignRole(RoleName::Doctor->value);

            $doctor = Doctor::create([
                'user_id' => $user->id,
                'appointment_duration' => $data['appointment_duration'],
                'bio' => $data['bio'] ?? null,
            ]);

            if (!empty($data['specialty_ids'])) {
                $doctor->specialties()->sync($data['specialty_ids']);
            }

            return $doctor;
        });

        $doctor->load(['user', 'specialties', 'schedules']);

        return ApiResponse::success(DoctorResource::make($doctor)->resolve(), 'Doctor created successfully.', 201);
    }

    public function update(UpdateDoctorRequest $request, Doctor $doctor): JsonResponse
    {
        $data = $request->validated();
        $doctor->load('user');

        DB::transaction(function () use ($doctor, $data) {
            $userData = Arr::only($data, ['name', 'email', 'phone', 'password']);
            if ($userData !== []) {
                $doctor->user->update($userData);
            }

            $doctorData = Arr::only($data, ['bio', 'is_active']);
            if ($doctorData !== []) {
                $doctor->update($doctorData);
            }
        });

        $doctor->load(['user', 'specialties', 'schedules']);

        return ApiResponse::success(DoctorResource::make($doctor)->resolve(), 'Doctor updated successfully.');
    }

    /**
     * Rule R19: a doctor with upcoming appointments cannot be deleted.
     * A doctor who only has old appointments is deactivated (his history must be kept).
     */
    public function destroy(Doctor $doctor): JsonResponse
    {
        $hasUpcoming = Appointment::where('doctor_id', $doctor->id)->active()->upcoming()->exists();

        if ($hasUpcoming) {
            throw new BusinessRuleException(
                'HAS_UPCOMING_APPOINTMENTS',
                'Cannot delete: upcoming appointments exist.',
                409
            );
        }

        if (Appointment::where('doctor_id', $doctor->id)->exists()) {
            $doctor->update(['is_active' => false]);
            $doctor->load(['user', 'specialties', 'schedules']);

            return ApiResponse::success(
                DoctorResource::make($doctor)->resolve(),
                'The doctor has appointment history, so he was deactivated instead of deleted.'
            );
        }

        DB::transaction(function () use ($doctor) {
            $user = $doctor->user;
            $doctor->delete(); // schedules and specialty links are deleted by the database (cascade)
            $user->delete();
        });

        return ApiResponse::success(null, 'Doctor deleted successfully.');
    }
}
