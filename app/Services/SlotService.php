<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Calculates the time slots of a doctor (see ANALYSIS.md section 8).
 *
 * Slots are calculated on every request and never cached,
 * so a cancelled appointment is available again immediately.
 *
 * Each slot is an array: ['start' => Carbon, 'end' => Carbon]
 */
class SlotService
{
    /**
     * Rule R1 and the maximum advance booking period.
     * The date must be today or later, and not further than "max_advance_days" ahead.
     */
    public function ensureDateIsBookable(Carbon $date): void
    {
        $day = $date->copy()->startOfDay();

        if ($day->lt(Carbon::today())) {
            throw new BusinessRuleException(
                'APPOINTMENT_IN_PAST',
                'Cannot book an appointment in the past.',
                422
            );
        }

        $maxDays = config('clinic.max_advance_days');

        if ($day->gt(Carbon::today()->addDays($maxDays))) {
            throw new BusinessRuleException(
                'BOOKING_TOO_FAR_AHEAD',
                "Appointments can only be booked up to {$maxDays} days ahead.",
                422
            );
        }
    }

    /**
     * The free slots of a doctor on one day:
     * all slots of the shift, minus the booked ones, minus the ones that already started.
     */
    public function availableSlots(Doctor $doctor, Carbon $date): Collection
    {
        $allSlots = $this->allSlots($doctor, $date);

        if ($allSlots->isEmpty()) {
            return $allSlots;
        }

        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();

        // One query: the active appointments of the doctor on this day
        $appointments = Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->active()
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get(['starts_at', 'ends_at']);

        $now = Carbon::now();

        return $allSlots
            ->filter(function (array $slot) use ($appointments, $now) {
                // Remove slots that already started (or are in the past)
                if ($slot['start']->lte($now)) {
                    return false;
                }

                // Remove slots that overlap an active appointment
                foreach ($appointments as $appointment) {
                    if ($slot['start']->lt($appointment->ends_at) && $slot['end']->gt($appointment->starts_at)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();
    }

    /**
     * All slots of the doctor's shift on that day, booked or not.
     * The booking service uses it to check that a requested time is on the slot grid (R2).
     */
    public function allSlots(Doctor $doctor, Carbon $date): Collection
    {
        $shift = DoctorSchedule::query()
            ->where('doctor_id', $doctor->id)
            ->where('day_of_week', $date->dayOfWeek) // 0 = Sunday ... 6 = Saturday
            ->first();

        // No shift on this day: the doctor does not work
        if (!$shift) {
            return collect();
        }

        $day = $date->copy()->startOfDay();
        $start = $day->copy()->setTimeFromTimeString($shift->start_time);
        $end = $day->copy()->setTimeFromTimeString($shift->end_time);
        $duration = $doctor->appointment_duration;

        // The last slot must end inside the shift, so it starts at (end - duration)
        $lastStart = $end->copy()->subMinutes($duration);

        if ($lastStart->lt($start)) {
            return collect();
        }

        $slots = collect();

        foreach (CarbonPeriod::create($start, "{$duration} minutes", $lastStart) as $slotStart) {
            $slotStart = Carbon::instance($slotStart);

            $slots->push([
                'start' => $slotStart->copy(),
                'end' => $slotStart->copy()->addMinutes($duration),
            ]);
        }

        return $slots;
    }
}
