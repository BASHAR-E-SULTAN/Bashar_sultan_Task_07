<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\CancelAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentLifecycleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;


class AppointmentActionController extends Controller
{
    /** POST /api/appointments/{appointment}/confirm */
    public function confirm(Appointment $appointment, AppointmentLifecycleService $service): JsonResponse
    {
        Gate::authorize('confirm', $appointment);

        return $this->respond($service->confirm($appointment), 'Appointment confirmed.');
    }

    /** POST /api/appointments/{appointment}/cancel   (optional body: reason) */
    public function cancel(CancelAppointmentRequest $request, Appointment $appointment, AppointmentLifecycleService $service): JsonResponse
    {
        Gate::authorize('cancel', $appointment);

        $appointment = $service->cancel($appointment, $request->user(), $request->validated('reason'));

        return $this->respond($appointment, 'Appointment cancelled.');
    }

    /** POST /api/appointments/{appointment}/check-in */
    public function checkIn(Appointment $appointment, AppointmentLifecycleService $service): JsonResponse
    {
        Gate::authorize('checkIn', $appointment);

        return $this->respond($service->checkIn($appointment), 'Patient arrival recorded.');
    }

    /** POST /api/appointments/{appointment}/no-show */
    public function noShow(Appointment $appointment, AppointmentLifecycleService $service): JsonResponse
    {
        Gate::authorize('markNoShow', $appointment);

        $appointment = $service->markNoShow($appointment);

        $this->loadRelations($appointment);

        // Tell the caller if this no-show restricted the patient (rule R16)
        $patient = $appointment->patient;

        return ApiResponse::success(
            AppointmentResource::make($appointment)->resolve(),
            'No-show recorded.',
            200,
            [
                'patient_restricted' => $patient->isRestricted(),
                'restricted_until' => $patient->isRestricted() ? $patient->restricted_until->toIso8601String() : null,
            ]
        );
    }

    private function respond(Appointment $appointment, string $message): JsonResponse
    {
        $this->loadRelations($appointment);

        return ApiResponse::success(AppointmentResource::make($appointment)->resolve(), $message);
    }

    private function loadRelations(Appointment $appointment): void
    {
        $appointment->load(['patient:id,name,phone,restricted_until', 'doctor.user:id,name', 'specialty:id,name']);
    }
}
