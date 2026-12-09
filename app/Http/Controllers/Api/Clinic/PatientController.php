<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\ListPatientsRequest;
use App\Http\Requests\Clinic\StorePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PatientController extends Controller
{
    /**
     * List and search patients.
     * GET /api/patients?search=ahmad&restricted=1
     *
     * Users who can book for any patient (reception, admin) see all patients.
     * Everyone else (a patient) sees only himself.
     */
    public function index(ListPatientsRequest $request): JsonResponse
    {
        $user = $request->user();
        $canSeeAll = $user->can('appointments.book-for-patient');

        $patients = User::query()
            ->role(RoleName::Patient->value)
            ->when(!$canSeeAll, fn($query) => $query->whereKey($user->id))
            ->when($request->query('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->boolean('restricted'), fn($query) => $query->where('restricted_until', '>', now()))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::paginated(
            $patients,
            PatientResource::collection($patients->items())->resolve(),
            'Patients list.'
        );
    }

    /**
     * Reception registers a new patient (without a password).
     * POST /api/patients
     */
    public function store(StorePatientRequest $request): JsonResponse
    {
        $patient = User::create($request->validated());
        $patient->assignRole(RoleName::Patient->value);

        return ApiResponse::success(PatientResource::make($patient)->resolve(), 'Patient registered successfully.', 201);
    }
}
