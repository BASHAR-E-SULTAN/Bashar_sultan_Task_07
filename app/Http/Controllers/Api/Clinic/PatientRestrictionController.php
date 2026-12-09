<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\PatientResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PatientRestrictionController extends Controller
{

    public function unrestrict(User $patient): JsonResponse
    {
        // The id in the URL must belong to a patient
        abort_unless($patient->hasRole(RoleName::Patient->value), 404);

        if (!$patient->isRestricted()) {
            throw new BusinessRuleException('NOT_RESTRICTED', 'Patient is not restricted.', 422);
        }

        // restricted_* columns are not mass assignable, so forceFill is used
        $patient->forceFill([
            'restricted_at' => null,
            'restricted_until' => null,
            'no_show_reset_at' => now(),
        ])->save();

        return ApiResponse::success(PatientResource::make($patient)->resolve(), 'Patient restriction lifted.');
    }
}
