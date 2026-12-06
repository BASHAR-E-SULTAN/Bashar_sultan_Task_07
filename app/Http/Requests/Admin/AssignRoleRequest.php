<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for assigning a role to a user.
 */
class AssignRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route is protected by the "permission:users.assign-role" middleware
    }

    public function rules(): array
    {
        return [
            'role' => [
                'required',
                'string',
                Rule::exists('roles', 'name')->where('guard_name', 'api'),
            ],
        ];
    }
}
