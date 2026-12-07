<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpecialtyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the "permission:specialties.manage" middleware
    }

    public function rules(): array
    {
        $specialty = $this->route('specialty'); // the Specialty model found from the URL

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('specialties', 'name')->ignore($specialty->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
