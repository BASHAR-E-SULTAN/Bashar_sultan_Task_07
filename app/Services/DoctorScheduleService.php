<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Replaces the weekly schedule (and optionally the appointment duration) of a doctor.
 * Rule R18: the change is rejected if upcoming active appointments fall outside the new schedule.
 */
class DoctorScheduleService
{
    /**
     * @param array $shifts   each item: ['day_of_week' => 0..6, 'start_time' => 'H:i', 'end_time' => 'H:i']
     * @param int|null $duration new appointment duration in minutes (null = keep the current one)
     */
    public function update(Doctor $doctor, array $shifts, ?int $duration): void
    {
        $duration = $duration ?? $doctor->appointment_duration;

        $this->ensureShiftsFitDuration($shifts, $duration);

        DB::transaction(function () use ($doctor, $shifts, $duration) {
            // Lock the doctor row so a booking cannot slip in while the schedule changes
            Doctor::whereKey($doctor->id)->lockForUpdate()->first();

            $conflicts = $this->findConflicts($doctor, $shifts);

            if ($conflicts !== []) {
                throw new BusinessRuleException(
                    'SCHEDULE_CONFLICT',
                    'Existing appointments fall outside the new schedule.',
                    409,
                    ['conflicting_appointments' => $conflicts]
                );
            }

            $doctor->update(['appointment_duration' => $duration]);

            // Replace all shifts with the new ones
            $doctor->schedules()->delete();

            foreach ($shifts as $shift) {
                $doctor->schedules()->create([
                    'day_of_week' => $shift['day_of_week'],
                    'start_time' => $shift['start_time'],
                    'end_time' => $shift['end_time'],
                ]);
            }
        });
    }

    /** Every shift must be long enough for at least one appointment. */
    private function ensureShiftsFitDuration(array $shifts, int $duration): void
    {
        foreach ($shifts as $index => $shift) {
            $minutes = (strtotime($shift['end_time']) - strtotime($shift['start_time'])) / 60;

            if ($minutes < $duration) {
                throw ValidationException::withMessages([
                    "schedules.$index.end_time" => "The shift must be at least $duration minutes long (one appointment).",
                ]);
            }
        }
    }

    /**
     * Upcoming active appointments that do not fit inside the new shifts.
     * Returns a list of small arrays (empty list = no conflict).
     */
    private function findConflicts(Doctor $doctor, array $shifts): array
    {
        $shiftByDay = collect($shifts)->keyBy('day_of_week');

        $appointments = Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->active()
            ->upcoming()
            ->orderBy('starts_at')
            ->get();

        $conflicts = [];

        foreach ($appointments as $appointment) {
            $shift = $shiftByDay->get($appointment->starts_at->dayOfWeek);

            $fits = $shift !== null
                && $appointment->starts_at->format('H:i') >= $shift['start_time']
                && $appointment->ends_at->format('H:i') <= $shift['end_time'];

            if (!$fits) {
                $conflicts[] = [
                    'id' => $appointment->id,
                    'starts_at' => $appointment->starts_at->toIso8601String(),
                    'ends_at' => $appointment->ends_at->toIso8601String(),
                    'status' => $appointment->status->value,
                ];
            }
        }

        return $conflicts;
    }
}
