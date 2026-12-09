<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class MedicalRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isOwnerDoctor = (int) $request->user()->doctor()->value('id') === (int) $this->doctor_id;

        return [
            'id' => $this->id,
            'appointment_id' => $this->appointment_id,
            'diagnosis' => $this->diagnosis,
            'prescription' => $this->prescription,
            'procedures' => $this->procedures,
            'notes' => $this->when($isOwnerDoctor, $this->notes),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
