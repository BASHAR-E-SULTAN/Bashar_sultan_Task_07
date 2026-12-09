<?php

namespace App\Http\Requests\Clinic;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the permission middleware and MedicalRecordPolicy
    }

    public function rules(): array
    {
        return [
            'diagnosis' => ['required', 'string', 'max:5000'],
            'prescription' => ['nullable', 'string', 'max:5000'],
            'procedures' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'], // internal notes, hidden from the patient
        ];
    }
}
