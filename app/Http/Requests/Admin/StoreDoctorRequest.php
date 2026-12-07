<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Creates a doctor: a user account (role "doctor") plus the doctor profile.
 */
class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the "permission:doctors.manage" middleware
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
            'appointment_duration' => ['required', 'integer', 'min:10', 'max:240'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'specialty_ids' => ['nullable', 'array'],
            'specialty_ids.*' => ['integer', 'distinct', 'exists:specialties,id'],
        ];
    }
}
