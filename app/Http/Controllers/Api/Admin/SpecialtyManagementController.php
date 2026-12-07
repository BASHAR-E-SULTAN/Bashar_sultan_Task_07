<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSpecialtyRequest;
use App\Http\Requests\Admin\UpdateSpecialtyRequest;
use App\Http\Resources\SpecialtyResource;
use App\Models\Appointment;
use App\Models\Specialty;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Admin: create, update and delete specialties.
 */
class SpecialtyManagementController extends Controller
{
    public function store(StoreSpecialtyRequest $request): JsonResponse
    {
        $specialty = Specialty::create($request->validated());

        return ApiResponse::success(SpecialtyResource::make($specialty)->resolve(), 'Specialty created successfully.', 201);
    }

    public function update(UpdateSpecialtyRequest $request, Specialty $specialty): JsonResponse
    {
        $specialty->update($request->validated());

        return ApiResponse::success(SpecialtyResource::make($specialty)->resolve(), 'Specialty updated successfully.');
    }

    /**
     * Rule R19: a specialty with upcoming appointments cannot be deleted.
     * A specialty that only has old appointments is deactivated (its history must be kept).
     */
    public function destroy(Specialty $specialty): JsonResponse
    {
        $hasUpcoming = Appointment::where('specialty_id', $specialty->id)->active()->upcoming()->exists();

        if ($hasUpcoming) {
            throw new BusinessRuleException(
                'HAS_UPCOMING_APPOINTMENTS',
                'Cannot delete: upcoming appointments exist.',
                409
            );
        }

        if (Appointment::where('specialty_id', $specialty->id)->exists()) {
            $specialty->update(['is_active' => false]);

            return ApiResponse::success(
                SpecialtyResource::make($specialty)->resolve(),
                'The specialty has appointment history, so it was deactivated instead of deleted.'
            );
        }

        $specialty->delete();

        return ApiResponse::success(null, 'Specialty deleted successfully.');
    }
}
