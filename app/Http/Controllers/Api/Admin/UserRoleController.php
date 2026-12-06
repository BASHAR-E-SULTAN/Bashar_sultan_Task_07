<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class UserRoleController extends Controller
{
    /**
     * Assign a role to a user. The new role REPLACES the old one (syncRoles).
     * The admin role cannot be taken from the last admin (rule R15).
     */
    public function assign(AssignRoleRequest $request, User $user): JsonResponse
    {
        $newRole = $request->validated('role');
        $adminRole = RoleName::Admin->value;

        if ($user->hasRole($adminRole) && $newRole !== $adminRole) {
            $adminsCount = User::role($adminRole)->count();

            if ($adminsCount <= 1) {
                throw new BusinessRuleException('LAST_ADMIN', 'At least one admin must remain.', 409);
            }
        }

        $user->syncRoles([$newRole]);

        return ApiResponse::success(UserResource::make($user)->resolve(), 'Role assigned successfully.');
    }
}
