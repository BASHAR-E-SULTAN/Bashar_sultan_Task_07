<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shape of a doctor in API responses.
 * Relations (user, specialties, schedules) must be loaded by the controller.
 * Email and phone are returned only to users who can manage doctors.
 */
class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canManage = $request->user()?->can('doctors.manage') ?? false;

        return [
            'id' => $this->id,
            'name' => $this->whenLoaded('user', fn() => $this->user->name),
            'email' => $this->when($canManage && $this->relationLoaded('user'), fn() => $this->user->email),
            'phone' => $this->when($canManage && $this->relationLoaded('user'), fn() => $this->user->phone),
            'bio' => $this->bio,
            'appointment_duration' => $this->appointment_duration,
            'is_active' => $this->is_active,
            'specialties' => SpecialtyResource::collection($this->whenLoaded('specialties')),
            'schedules' => $this->whenLoaded('schedules', fn() => $this->schedules->map(fn($shift) => [
                'day_of_week' => $shift->day_of_week,
                'day_name' => Carbon::getDays()[$shift->day_of_week],
                'start_time' => substr($shift->start_time, 0, 5),
                'end_time' => substr($shift->end_time, 0, 5),
            ])->values()),
        ];
    }
}
