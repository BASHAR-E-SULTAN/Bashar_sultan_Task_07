<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Support\ApiResponse;
use App\Support\RoleProtection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    /**
     * List roles with search and filter.
     * Optional filters: ?search=doc  and  ?permission=medical-records.write
     */
    public function index(Request $request): JsonResponse
    {
        $roles = Role::query()
            ->where('guard_name', 'api')
            ->withCount(['permissions', 'users'])
            ->when($request->query('search'), fn($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->query('permission'), function ($query, $permission) {
                $query->whereHas('permissions', fn($q) => $q->where('name', $permission));
            })
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            RoleResource::collection($roles)->resolve(),
            'Roles list.',
            200,
            ['total' => $roles->count()]
        );
    }

    /**
     * Create a role with its permissions.
     */
    public function store(StoreRoleRequest $request): JsonResponse
    {
        // A transaction: if something fails, nothing is saved
        $role = DB::transaction(function () use ($request) {
            $role = Role::create([
                'name' => $request->validated('name'),
                'guard_name' => 'api',
            ]);

            $role->syncPermissions($request->validated('permissions') ?? []);

            return $role;
        });

        $role->load('permissions');

        return ApiResponse::success(RoleResource::make($role)->resolve(), 'Role created successfully.', 201);
    }

    /**
     * Update a role. If "permissions" is sent, it replaces all the role permissions (syncPermissions).
     */
    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        RoleProtection::ensureNotProtected($role);

        $data = $request->validated();

        DB::transaction(function () use ($data, $role) {
            if (array_key_exists('name', $data)) {
                $role->update(['name' => $data['name']]);
            }

            if (array_key_exists('permissions', $data)) {
                $role->syncPermissions($data['permissions']);
            }
        });

        // Clear Spatie's cache so the change is visible immediately
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role->load('permissions');

        return ApiResponse::success(RoleResource::make($role)->resolve(), 'Role updated successfully.');
    }

    /**
     * Delete a role (not the admin role, and not a role that has users).
     */
    public function destroy(Role $role): JsonResponse
    {
        RoleProtection::ensureNotProtected($role);

        if ($role->users()->exists()) {
            throw new BusinessRuleException('ROLE_IN_USE', 'Role is assigned to users.', 409);
        }

        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ApiResponse::success(null, 'Role deleted successfully.');
    }
}
