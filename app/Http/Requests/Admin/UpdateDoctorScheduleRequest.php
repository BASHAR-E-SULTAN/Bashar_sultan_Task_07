<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Sets the weekly schedule of a doctor (one shift per day) and, optionally, his appointment duration.
 * day_of_week: 0 = Sunday ... 6 = Saturday.
 * "schedules" replaces the whole weekly schedule; an empty list means the doctor has no working days.
 */
class UpdateDoctorScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the "permission:doctors.manage-schedule" middleware
    }

    public function rules(): array
    {
        return [
            'appointment_duration' => ['sometimes', 'integer', 'min:10', 'max:240'],
            'schedules' => ['present', 'array'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
        ];
    }
}
