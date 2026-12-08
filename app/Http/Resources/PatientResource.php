<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shape of a patient in API responses (no roles or permissions, so it is cheap for lists).
 */
class PatientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'is_restricted' => $this->isRestricted(),
            'restricted_until' => $this->isRestricted() ? $this->restricted_until->toIso8601String() : null,
        ];
    }
}
