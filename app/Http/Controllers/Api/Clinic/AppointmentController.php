<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\ListAppointmentsRequest;
use App\Http\Requests\Clinic\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentBookingService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class AppointmentController extends Controller
{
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

    /**
     * The logged-in patient's own appointments (upcoming and past).
     * GET /api/appointments/mine?when=upcoming&status=confirmed&doctor_id=1&date=2026-12-13
     */
    public function mine(ListAppointmentsRequest $request): JsonResponse
    {
        // The patient_id filter is ignored here: a patient only ever sees his own appointments (R9)
        $query = Appointment::query()->forPatient($request->user()->id);

        return $this->listResponse($request, $query, 'My appointments.');
    }

    /**
     * All appointments (reception and admin).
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
    public function show(Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);

        $appointment->load(['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name']);

        return ApiResponse::success(AppointmentResource::make($appointment)->resolve(), 'Appointment details.');
    }

    /**
     * Applies the shared filters, loads the relations once (no N+1) and returns a paginated response.
     */
    private function listResponse(ListAppointmentsRequest $request, Builder $query, string $message): JsonResponse
    {
        $query
            ->with(['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name'])
            ->withStatus($request->query('status'))
            ->when($request->filled('doctor_id'), fn($q) => $q->forDoctor($request->integer('doctor_id')))
            ->when($request->filled('date'), function ($q) use ($request) {
                $day = Carbon::parse($request->query('date'))->startOfDay();
                $q->where('starts_at', '>=', $day)->where('starts_at', '<', $day->copy()->addDay());
            });

        // "upcoming" shows the nearest first; everything else shows the newest first
        if ($request->query('when') === 'upcoming') {
            $query->upcoming()->orderBy('starts_at');
        } elseif ($request->query('when') === 'past') {
            $query->past()->orderByDesc('starts_at');
        } else {
            $query->orderByDesc('starts_at');
        }

        $appointments = $query->paginate($request->integer('per_page', 15));

        return ApiResponse::paginated(
            $appointments,
            AppointmentResource::collection($appointments->items())->resolve(),
            $message
        );
    }
}
