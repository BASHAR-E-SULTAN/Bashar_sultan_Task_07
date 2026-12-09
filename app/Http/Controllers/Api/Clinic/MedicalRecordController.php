<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StoreMedicalRecordRequest;
use App\Http\Requests\Clinic\UpdateMedicalRecordRequest;
use App\Http\Resources\MedicalRecordResource;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Services\MedicalRecordService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MedicalRecordController extends Controller
{

    public function show(Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', [MedicalRecord::class, $appointment]);

        $record = MedicalRecord::where('appointment_id', $appointment->id)->firstOrFail();

        return ApiResponse::success(MedicalRecordResource::make($record)->resolve(), 'Medical record.');
    }


    public function store(StoreMedicalRecordRequest $request, Appointment $appointment, MedicalRecordService $service): JsonResponse
    {
        Gate::authorize('create', [MedicalRecord::class, $appointment]);

        $record = $service->create($appointment, $request->validated());

        return ApiResponse::success(
            MedicalRecordResource::make($record)->resolve(),
            'Medical record saved. The appointment is completed.',
            201
        );
    }

    /**
     * Edit the record (also allowed after the appointment is completed).
     * PUT /api/appointments/{appointment}/medical-record
     */
    public function update(UpdateMedicalRecordRequest $request, Appointment $appointment, MedicalRecordService $service): JsonResponse
    {
        Gate::authorize('update', [MedicalRecord::class, $appointment]);

        $record = $service->update($appointment, $request->validated());

        return ApiResponse::success(MedicalRecordResource::make($record)->resolve(), 'Medical record updated successfully.');
    }
}
