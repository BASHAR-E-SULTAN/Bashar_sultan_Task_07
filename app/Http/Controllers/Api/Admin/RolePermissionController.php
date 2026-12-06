<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RolePermissionsRequest;
use App\Http\Resources\RoleResource;
use App\Support\ApiResponse;
use App\Support\RoleProtection;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    /**
     * Show the permissions of one role.
     */
    public function index(Role $role): JsonResponse
    {
        return $this->roleResponse($role, 'Role permissions.');
    }

    /**
     * Add extra permissions to a role (givePermissionTo). Existing permissions stay.
     */
    public function add(RolePermissionsRequest $request, Role $role): JsonResponse
    {
        RoleProtection::ensureNotProtected($role);

        $role->givePermissionTo($request->validated('permissions'));

        return $this->roleResponse($role, 'Permissions added successfully.');
    }

    /**
     * Revoke specific permissions from a role (revokePermissionTo). Other permissions stay.
     */
    public function revoke(RolePermissionsRequest $request, Role $role): JsonResponse
    {
        RoleProtection::ensureNotProtected($role);

        $role->revokePermissionTo($request->validated('permissions'));

        return $this->roleResponse($role, 'Permissions revoked successfully.');
    }

    /** Returns the role with its permission names. */
    private function roleResponse(Role $role, string $message): JsonResponse
    {
        $role->load('permissions');

        return ApiResponse::success(RoleResource::make($role)->resolve(), $message);
    }
}
