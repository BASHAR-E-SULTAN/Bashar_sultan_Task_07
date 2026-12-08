<?php

namespace App\Http\Requests\Clinic;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the available slots endpoint: ?date=2026-12-13
 */
class SlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // protected by the "permission:slots.view" middleware
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
