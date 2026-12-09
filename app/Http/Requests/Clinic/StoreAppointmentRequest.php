<?php

namespace App\Http\Requests\Clinic;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for booking an appointment.
 * Only reception and admin send "patient_id". For a patient the field is not validated,
 * so validated() drops it and a patient can never book for someone else.
 */
class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the permission middleware
    }

    public function rules(): array
    {
        $rules = [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'specialty_id' => ['required', 'integer', 'exists:specialties,id'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i'], // use a value from the slots endpoint
        ];

        if ($this->user()->can('appointments.book-for-patient')) {
            $rules['patient_id'] = ['required', 'integer', 'exists:users,id'];
        }

        return $rules;
    }
}
