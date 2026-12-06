<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    /**
     * List all permissions.
     * Optional filters: ?search=view  and  ?group=appointments
     */
    public function index(Request $request): JsonResponse
    {
        $permissions = Permission::query()
            ->where('guard_name', 'api')
            ->when($request->query('search'), fn($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->query('group'), fn($query, $group) => $query->where('name', 'like', "{$group}.%"))
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            PermissionResource::collection($permissions)->resolve(),
            'Permissions list.',
            200,
            ['total' => $permissions->count()]
        );
    }
}
