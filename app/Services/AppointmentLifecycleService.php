<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;


class AppointmentLifecycleService
{
    /**
     * pending -> confirmed (reception / admin).
     */
    public function confirm(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment) {
            $appointment = $this->lock($appointment);

            $this->ensureCanMoveTo($appointment, AppointmentStatus::Confirmed);

            $appointment->update(['status' => AppointmentStatus::Confirmed]);

            return $appointment;
        });
    }

    /**
     * pending / confirmed -> cancelled.
     * A user who can cancel any appointment (reception, admin) can cancel at any time.
     * Everyone else (the patient) must cancel at least N hours before the start (R7).
     */
    public function cancel(Appointment $appointment, User $user, ?string $reason): Appointment
    {
        return DB::transaction(function () use ($appointment, $user, $reason) {
            $appointment = $this->lock($appointment);

            $this->ensureCanMoveTo($appointment, AppointmentStatus::Cancelled);

            if (!$user->can('appointments.cancel-any')) {
                $hours = config('clinic.cancellation_hours');

                if ($appointment->starts_at->lt(Carbon::now()->addHours($hours))) {
                    throw new BusinessRuleException(
                        'CANCELLATION_WINDOW_CLOSED',
                        "Cancellation is only allowed {$hours}+ hours before the appointment.",
                        422
                    );
                }
            }

            $appointment->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_at' => Carbon::now(),
                'cancelled_by' => $user->id,
                'cancellation_reason' => $reason,
            ]);

            return $appointment;
        });
    }

    /**
     * confirmed -> arrived (reception / admin), only on the day of the appointment.
     */
    public function checkIn(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment) {
            $appointment = $this->lock($appointment);

            $this->ensureCanMoveTo($appointment, AppointmentStatus::Arrived);

            if (!$appointment->starts_at->isSameDay(Carbon::now())) {
                throw new BusinessRuleException(
                    'NOT_APPOINTMENT_DAY',
                    'Check-in is only allowed on the day of the appointment.',
                    422
                );
            }

            $appointment->update([
                'status' => AppointmentStatus::Arrived,
                'checked_in_at' => Carbon::now(),
            ]);

            return $appointment;
        });
    }

    /**
     * pending / confirmed -> no_show (reception / admin), only after the appointment started (R17).
     * Then the automatic restriction rule (R16) is applied to the patient.
     */
    public function markNoShow(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment) {
            $appointment = $this->lock($appointment);

            $this->ensureCanMoveTo($appointment, AppointmentStatus::NoShow);

            if (Carbon::now()->lt($appointment->starts_at)) {
                throw new BusinessRuleException(
                    'APPOINTMENT_NOT_STARTED',
                    'Cannot mark no-show before the appointment starts.',
                    422
                );
            }

            $appointment->update(['status' => AppointmentStatus::NoShow]);

            $this->restrictPatientIfNeeded($appointment->patient_id);

            return $appointment;
        });
    }

    /**
     * Rule R16: two no-shows inside the last 60 days restrict the patient for 14 days.
     * The days are counted from the appointment date (starts_at).
     * When an admin lifts a restriction, no_show_reset_at is set, and older no-shows are not counted again.
     */
    private function restrictPatientIfNeeded(int $patientId): void
    {
        $patient = User::whereKey($patientId)->lockForUpdate()->firstOrFail();

        $windowStart = Carbon::now()->subDays(config('clinic.no_show_window_days'));

        if ($patient->no_show_reset_at && $patient->no_show_reset_at->gt($windowStart)) {
            $windowStart = $patient->no_show_reset_at;
        }

        $noShows = Appointment::query()
            ->where('patient_id', $patient->id)
            ->where('status', AppointmentStatus::NoShow->value)
            ->where('starts_at', '>', $windowStart)
            ->count();

        if ($noShows >= config('clinic.no_show_limit') && !$patient->isRestricted()) {
            // restricted_* columns are not mass assignable, so forceFill is used
            $patient->forceFill([
                'restricted_at' => Carbon::now(),
                'restricted_until' => Carbon::now()->addDays(config('clinic.restriction_days')),
            ])->save();
        }
    }

    /** Reads the appointment again with a lock, so the status we check is the real current one. */
    private function lock(Appointment $appointment): Appointment
    {
        return Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
    }

    /** Rule R8: only the transitions of the status table are allowed. */
    private function ensureCanMoveTo(Appointment $appointment, AppointmentStatus $target): void
    {
        if (!$appointment->status->canTransitionTo($target)) {
            throw new BusinessRuleException(
                'INVALID_STATUS_TRANSITION',
                "Cannot change status from {$appointment->status->value} to {$target->value}.",
                409
            );
        }
    }
}
