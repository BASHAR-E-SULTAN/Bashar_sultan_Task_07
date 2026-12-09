<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;


class MedicalRecordPolicy
{

    public function view(User $user, Appointment $appointment): bool
    {
        if (!$user->can('medical-records.view')) {
            return false;
        }

        if ($this->isDoctorOf($user, $appointment)) {
            return true;
        }

        return $appointment->patient_id === $user->id
            && $appointment->status === AppointmentStatus::Completed;
    }

    /** Create the record: only the doctor of the appointment. */
    public function create(User $user, Appointment $appointment): bool
    {
        return $user->can('medical-records.write') && $this->isDoctorOf($user, $appointment);
    }

    /** Edit the record: only the doctor of the appointment (also after the appointment is completed). */
    public function update(User $user, Appointment $appointment): bool
    {
        return $user->can('medical-records.write') && $this->isDoctorOf($user, $appointment);
    }

    private function isDoctorOf(User $user, Appointment $appointment): bool
    {
        return (int) $user->doctor()->value('id') === (int) $appointment->doctor_id;
    }
}
