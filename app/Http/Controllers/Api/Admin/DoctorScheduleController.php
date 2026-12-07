<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateDoctorScheduleRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Services\DoctorScheduleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Admin: set the weekly schedule and the appointment duration of a doctor.
 */
class DoctorScheduleController extends Controller
{
    public function update(UpdateDoctorScheduleRequest $request, Doctor $doctor, DoctorScheduleService $service): JsonResponse
    {
        $data = $request->validated();

        // The service checks the rules (R18) and saves everything in one transaction
        $service->update($doctor, $data['schedules'], $data['appointment_duration'] ?? null);

        $doctor->load(['user', 'specialties', 'schedules' => fn($query) => $query->orderBy('day_of_week')]);

        return ApiResponse::success(DoctorResource::make($doctor)->resolve(), 'Doctor schedule updated successfully.');
    }
}
