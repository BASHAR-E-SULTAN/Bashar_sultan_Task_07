<?php

namespace App\Http\Requests\Clinic;

use App\Enums\AppointmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the appointments lists (all query-string parameters are optional).
 */
class ListAppointmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the permission middleware
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
            'when' => ['nullable', 'in:upcoming,past'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'patient_id' => ['nullable', 'integer', 'exists:users,id'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
