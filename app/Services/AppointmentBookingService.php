<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Booking rules R1..R6 and concurrency control (see ANALYSIS.md sections 7 and 9).
 *
 * All the booking rules live here (not in the controller or the model),
 * so the same code is used for self-booking and for reception booking.
 */
class AppointmentBookingService
{
    public function __construct(private SlotService $slots)
    {
    }

    /**
     * Books an appointment.
     *
     * @param User  $booker the logged-in user (a patient, or reception/admin)
     * @param array $data   doctor_id, specialty_id, starts_at ("Y-m-d H:i") and patient_id (reception/admin only)
     */
    public function book(User $booker, array $data): Appointment
    {
        // Reception/admin book for any patient; a patient books only for himself
        $bookingForOthers = $booker->can('appointments.book-for-patient');
        $patientId = $bookingForOthers ? (int) $data['patient_id'] : $booker->id;
        $startsAt = Carbon::createFromFormat('!Y-m-d H:i', $data['starts_at']);

        try {
            return DB::transaction(function () use ($booker, $data, $bookingForOthers, $patientId, $startsAt) {

                // Step 1: lock the rows. Always the doctor first, then the patient (same order = no deadlock).
                // A second request for the same doctor waits here until the first transaction finishes.
                $doctor = Doctor::whereKey($data['doctor_id'])->lockForUpdate()->firstOrFail();
                $patient = User::whereKey($patientId)->lockForUpdate()->firstOrFail();

                // Step 2: run ALL the rules again, inside the transaction, on fresh data
                if (!$doctor->is_active) {
                    throw new BusinessRuleException('DOCTOR_NOT_AVAILABLE', 'This doctor is not available for booking.', 422);
                }

                if ($bookingForOthers && !$patient->hasRole(RoleName::Patient->value)) {
                    throw new BusinessRuleException('INVALID_PATIENT', 'The selected user is not a patient.', 422);
                }

                // R6: a restricted patient cannot book for himself (reception and admin are exempt)
                if (!$bookingForOthers && $patient->isRestricted()) {
                    $until = $patient->restricted_until->toDateString();

                    throw new BusinessRuleException(
                        'ACCOUNT_RESTRICTED',
                        "Your account is restricted until {$until}. Contact reception.",
                        403
                    );
                }

                // R1: not in the past (and not too far ahead)
                $this->slots->ensureDateIsBookable($startsAt);

                if ($startsAt->lte(Carbon::now())) {
                    throw new BusinessRuleException('APPOINTMENT_IN_PAST', 'Cannot book an appointment in the past.', 422);
                }

                // R2: inside the doctor's shift and exactly on the slot grid
                $slot = $this->slots->allSlots($doctor, $startsAt)
                    ->first(fn(array $slot) => $slot['start']->equalTo($startsAt));

                if (!$slot) {
                    throw new BusinessRuleException(
                        'OUTSIDE_WORKING_HOURS',
                        "The selected time is outside the doctor's working hours.",
                        422
                    );
                }

                // R5: the doctor works in the chosen specialty
                $practicesSpecialty = $doctor->specialties()
                    ->where('specialties.id', $data['specialty_id'])
                    ->exists();

                if (!$practicesSpecialty) {
                    throw new BusinessRuleException(
                        'DOCTOR_SPECIALTY_MISMATCH',
                        'The doctor does not practice this specialty.',
                        422
                    );
                }

                // R3: the doctor is free at this time
                $doctorBusy = Appointment::query()
                    ->where('doctor_id', $doctor->id)
                    ->active()
                    ->overlapping($slot['start'], $slot['end'])
                    ->exists();

                if ($doctorBusy) {
                    throw new BusinessRuleException('SLOT_ALREADY_BOOKED', 'This time slot is no longer available.', 409);
                }

                // R4: the patient has no other appointment at this time
                $patientBusy = Appointment::query()
                    ->where('patient_id', $patient->id)
                    ->active()
                    ->overlapping($slot['start'], $slot['end'])
                    ->exists();

                if ($patientBusy) {
                    throw new BusinessRuleException(
                        'PATIENT_TIME_CONFLICT',
                        'The patient already has an appointment at this time.',
                        409
                    );
                }

                // Step 3: save. A patient booking waits for confirmation; a reception booking is confirmed directly.
                return Appointment::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'specialty_id' => $data['specialty_id'],
                    'created_by' => $booker->id,
                    'starts_at' => $slot['start'],
                    'ends_at' => $slot['end'],
                    'status' => $bookingForOthers ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
                ]);
            });
        } catch (QueryException $e) {
            // Last line of defence: the unique indexes reject a double booking
            // even if the checks above were bypassed (error 1062 = duplicate entry).
            if (($e->errorInfo[1] ?? null) === 1062) {
                if (str_contains($e->getMessage(), 'uniq_patient_active_slot')) {
                    throw new BusinessRuleException(
                        'PATIENT_TIME_CONFLICT',
                        'The patient already has an appointment at this time.',
                        409
                    );
                }

                throw new BusinessRuleException('SLOT_ALREADY_BOOKED', 'This time slot is no longer available.', 409);
            }

            throw $e;
        }
    }
}
