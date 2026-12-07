<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Resources\SpecialtyResource;
use App\Models\Specialty;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Specialties list for every logged-in user (patients choose a specialty before booking).
 */
class SpecialtyController extends Controller
{
    /**
     * Optional filter: ?search=ortho
     * Users who can manage specialties also see the inactive ones.
     */
    public function index(Request $request): JsonResponse
    {
        $canManage = $request->user()->can('specialties.manage');

        $specialties = Specialty::query()
            ->when(!$canManage, fn($query) => $query->where('is_active', true))
            ->when($request->query('search'), fn($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            SpecialtyResource::collection($specialties)->resolve(),
            'Specialties list.',
            200,
            ['total' => $specialties->count()]
        );
    }
}
