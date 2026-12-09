<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;


class MedicalRecordService
{

    public function create(Appointment $appointment, array $data): MedicalRecord
    {
        return DB::transaction(function () use ($appointment, $data) {
            $appointment = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            // A record is created only for an appointment in the "arrived" status
            if ($appointment->status !== AppointmentStatus::Arrived) {
                throw new BusinessRuleException(
                    'INVALID_STATUS_TRANSITION',
                    'Medical record requires an arrived appointment.',
                    409
                );
            }

            $record = MedicalRecord::create([
                'appointment_id' => $appointment->id,
                'doctor_id' => $appointment->doctor_id,
                'diagnosis' => $data['diagnosis'],
                'prescription' => $data['prescription'] ?? null,
                'procedures' => $data['procedures'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // arrived -> completed (allowed by the status table)
            $appointment->update(['status' => AppointmentStatus::Completed]);

            return $record;
        });
    }

    /**
     * Edits an existing record. Allowed after the appointment is completed.
     */
    public function update(Appointment $appointment, array $data): MedicalRecord
    {
        $record = MedicalRecord::where('appointment_id', $appointment->id)->firstOrFail();

        $record->update(Arr::only($data, ['diagnosis', 'prescription', 'procedures', 'notes']));

        return $record;
    }
}
