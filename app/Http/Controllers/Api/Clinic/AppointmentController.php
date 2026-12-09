<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Api\Clinic\Concerns\ListsAppointments;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\ListAppointmentsRequest;
use App\Http\Requests\Clinic\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentBookingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AppointmentController extends Controller
{
    use ListsAppointments;


    private const TREATMENT_RELATION = 'medicalRecord:id,appointment_id,diagnosis,prescription,procedures';

    /**
     * Book an appointment. The booking rules are in AppointmentBookingService.
     * POST /api/appointments
     */
    public function store(StoreAppointmentRequest $request, AppointmentBookingService $bookingService): JsonResponse
    {
        $appointment = $bookingService->book($request->user(), $request->validated());

        $appointment->load(['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name']);

        return ApiResponse::success(
            AppointmentResource::make($appointment)->resolve(),
            'Appointment booked successfully.',
            201
        );
    }


    public function mine(ListAppointmentsRequest $request): JsonResponse
    {
        // The patient_id filter is ignored here: a patient only ever sees his own appointments (R9)
        $query = Appointment::query()->forPatient($request->user()->id);

        return $this->listResponse($request, $query, 'My appointments.', [self::TREATMENT_RELATION]);
    }

    /**
     * All appointments (reception and admin). The medical record is never loaded here.
     * GET /api/appointments?patient_id=5&doctor_id=1&status=pending&date=2026-12-13
     */
    public function index(ListAppointmentsRequest $request): JsonResponse
    {
        $query = Appointment::query();

        if ($request->filled('patient_id')) {
            $query->forPatient($request->integer('patient_id'));
        }

        return $this->listResponse($request, $query, 'Appointments list.');
    }

    /**
     * One appointment. AppointmentPolicy decides who may see it:
     * the patient who owns it, the doctor who owns it, reception and admin.
     * GET /api/appointments/{appointment}
     */
    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);

        $relations = ['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name'];

        // Only the patient himself receives the treatment details
        if ($request->user()->id === $appointment->patient_id) {
            $relations[] = self::TREATMENT_RELATION;
        }

        $appointment->load($relations);

        return ApiResponse::success(AppointmentResource::make($appointment)->resolve(), 'Appointment details.');
    }
}
