<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncDoctorSpecialtiesRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Admin: link a doctor to his specialties.
 */
class DoctorSpecialtyController extends Controller
{
    /**
     * sync() makes the doctor's specialties EXACTLY the list sent: extra links are removed.
     */
    public function sync(SyncDoctorSpecialtiesRequest $request, Doctor $doctor): JsonResponse
    {
        $doctor->specialties()->sync($request->validated('specialty_ids'));

        $doctor->load(['user', 'specialties', 'schedules']);

        return ApiResponse::success(DoctorResource::make($doctor)->resolve(), 'Doctor specialties updated successfully.');
    }
}
