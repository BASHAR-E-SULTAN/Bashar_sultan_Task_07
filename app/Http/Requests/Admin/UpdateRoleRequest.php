<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for updating a role.
 * If "permissions" is sent, it REPLACES all the permissions of the role.
 */
class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route is protected by the "permission:roles.update" middleware
    }

    public function rules(): array
    {
        $role = $this->route('role'); // the Role model found from the URL

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', 'api')->ignore($role->id),
            ],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'api'),
            ],
        ];
    }
}
