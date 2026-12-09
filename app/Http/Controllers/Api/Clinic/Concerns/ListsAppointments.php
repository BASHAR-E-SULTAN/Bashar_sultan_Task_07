<?php

namespace App\Http\Controllers\Api\Clinic\Concerns;

use App\Http\Requests\Clinic\ListAppointmentsRequest;
use App\Http\Resources\AppointmentResource;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;


trait ListsAppointments
{
    /**
     * Applies the shared filters, loads the relations once and returns a paginated response.
     *
     * @param array $extraRelations relations added by the caller (for example the patient's own treatment)
     */
    protected function listResponse(
        ListAppointmentsRequest $request,
        Builder $query,
        string $message,
        array $extraRelations = []
    ): JsonResponse {
        $relations = array_merge(
            ['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name'],
            $extraRelations
        );

        $query
            ->with($relations)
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
