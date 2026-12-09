<?php

namespace App\Http\Resources;

use App\Enums\AppointmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $showTreatment = $this->relationLoaded('medicalRecord')
            && $this->medicalRecord !== null
            && $this->status === AppointmentStatus::Completed
            && $request->user()?->id === $this->patient_id;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'patient' => $this->whenLoaded('patient', fn() => [
                'id' => $this->patient->id,
                'name' => $this->patient->name,
                'phone' => $this->patient->phone,
            ]),
            'doctor' => $this->whenLoaded('doctor', fn() => [
                'id' => $this->doctor->id,
                'name' => $this->doctor->relationLoaded('user') ? $this->doctor->user->name : null,
            ]),
            'specialty' => $this->whenLoaded('specialty', fn() => [
                'id' => $this->specialty->id,
                'name' => $this->specialty->name,
            ]),
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'treatment' => $this->when($showTreatment, fn() => [
                'diagnosis' => $this->medicalRecord->diagnosis,
                'prescription' => $this->medicalRecord->prescription,
                'procedures' => $this->medicalRecord->procedures,
            ]),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
