<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for adding permissions to a role or revoking permissions from it.
 */
class RolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // routes are protected by permission middleware
    }

    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'api'),
            ],
        ];
    }
}
