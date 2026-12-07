<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Updates the doctor's profile and account data.
 * The appointment duration and the weekly schedule are changed from the schedule endpoint only.
 */
class UpdateDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the "permission:doctors.manage" middleware
    }

    public function rules(): array
    {
        $userId = $this->route('doctor')->user_id; // the account of the doctor found from the URL

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['sometimes', 'required', 'string', 'regex:/^\+?[0-9]{7,15}$/', Rule::unique('users', 'phone')->ignore($userId)],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
