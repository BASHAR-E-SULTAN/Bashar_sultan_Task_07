<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * Ownership rules for appointments 
 *
 * The routes are already protected by permission middleware.
 * This policy is the second layer: it checks WHOSE appointment it is.
 * There is no before() method on purpose: nobody passes automatically.
 */
class AppointmentPolicy
{
    /**
     * View one appointment.
     * - reception/admin (view-all): any appointment
     * - patient (view-own): only his own appointment (R9)
     * - doctor (view-schedule): only an appointment of his own schedule (R10)
     */
    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->can('appointments.view-all')) {
            return true;
        }

        if ($user->can('appointments.view-own') && $appointment->patient_id === $user->id) {
            return true;
        }

        if ($user->can('appointments.view-schedule')) {
            return (int) $user->doctor()->value('id') === (int) $appointment->doctor_id;
        }

        return false;
    }

    /**
     * Cancel an appointment.
     * - cancel-any (reception/admin): any appointment
     * - cancel-own (patient): only his own appointment (R9). The 6 hour rule (R7) is checked in the service.
     */
    public function cancel(User $user, Appointment $appointment): bool
    {
        if ($user->can('appointments.cancel-any')) {
            return true;
        }

        return $user->can('appointments.cancel-own') && $appointment->patient_id === $user->id;
    }

    public function confirm(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.confirm');
    }

    public function checkIn(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.check-in');
    }

    public function markNoShow(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.mark-no-show');
    }
}
