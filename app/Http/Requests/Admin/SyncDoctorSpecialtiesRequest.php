<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SyncDoctorSpecialtiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the "permission:doctors.sync-specialties" middleware
    }

    public function rules(): array
    {
        return [
            'specialty_ids' => ['required', 'array', 'min:1'],
            'specialty_ids.*' => ['integer', 'distinct', 'exists:specialties,id'],
        ];
    }
}
