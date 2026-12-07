<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Doctors list and details for every logged-in user.
 */
class DoctorController extends Controller
{
    /**
     * Optional filters: ?specialty_id=1  and  ?search=omar
     * Users who can manage doctors also see the inactive ones.
     */
    public function index(Request $request): JsonResponse
    {
        $canManage = $request->user()->can('doctors.manage');

        $doctors = Doctor::query()
            ->with(['user:id,name,email,phone', 'specialties']) // eager loading: avoids one query per doctor
            ->when(!$canManage, fn($query) => $query->active())
            ->forSpecialty($request->integer('specialty_id') ?: null)
            ->when($request->query('search'), function ($query, $search) {
                $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$search}%"));
            })
            ->orderBy('id')
            ->get();

        return ApiResponse::success(
            DoctorResource::collection($doctors)->resolve(),
            'Doctors list.',
            200,
            ['total' => $doctors->count()]
        );
    }

    /**
     * One doctor with his specialties and weekly schedule.
     */
    public function show(Request $request, Doctor $doctor): JsonResponse
    {
        // An inactive doctor is hidden from users who cannot manage doctors
        abort_if(!$doctor->is_active && !$request->user()->can('doctors.manage'), 404);

        $doctor->load([
            'user:id,name,email,phone',
            'specialties',
            'schedules' => fn($query) => $query->orderBy('day_of_week'),
        ]);

        return ApiResponse::success(DoctorResource::make($doctor)->resolve(), 'Doctor details.');
    }
}
