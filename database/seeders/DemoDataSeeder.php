<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\RoleName;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\MedicalRecord;
use App\Models\Specialty;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'Password@123';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // ---------- 1. Specialties ----------
        $orthodontics = $this->specialty('Orthodontics', 'Braces and teeth alignment');
        $maxillofacial = $this->specialty('Maxillofacial Surgery', 'Jaw and facial surgery');
        $implants = $this->specialty('Implants', 'Dental implants');
        $this->specialty('Endodontics', 'Root canal treatment');
        $cosmetic = $this->specialty('Cosmetic Dentistry', 'Whitening and smile design');

        // ---------- 2. Staff accounts ----------
        $this->user('Clinic Manager', 'admin@clinic.test', '0500000001', RoleName::Admin);
        $this->user('Reception Employee', 'reception@clinic.test', '0500000002', RoleName::Reception);

        // ---------- 3. Doctors ----------
        // Doctor 1: Orthodontics + Cosmetic, Sunday/Tuesday 10:00-16:00, 30 minutes
        $doctor1 = $this->doctor(
            $this->user('Dr. Omar Khaled', 'doctor.ortho@clinic.test', '0500000003', RoleName::Doctor),
            30,
            'Orthodontics and cosmetic dentistry specialist.'
        );
        $doctor1->specialties()->sync([$orthodontics->id, $cosmetic->id]);
        $this->schedule($doctor1, [Carbon::SUNDAY, Carbon::TUESDAY], '10:00:00', '16:00:00');

        // Doctor 2: Implants + Maxillofacial, Monday/Wednesday/Thursday 09:00-15:00, 45 minutes
        $doctor2 = $this->doctor(
            $this->user('Dr. Lina Haddad', 'doctor.implant@clinic.test', '0500000004', RoleName::Doctor),
            45,
            'Implants and maxillofacial surgery specialist.'
        );
        $doctor2->specialties()->sync([$implants->id, $maxillofacial->id]);
        $this->schedule($doctor2, [Carbon::MONDAY, Carbon::WEDNESDAY, Carbon::THURSDAY], '09:00:00', '15:00:00');

        // ---------- 4. Patients ----------
        $patient1 = $this->user('Patient One', 'patient1@clinic.test', '0500000005', RoleName::Patient);
        $patient2 = $this->user('Patient Two', 'patient2@clinic.test', '0500000006', RoleName::Patient);
        $patient3 = $this->user('Patient Three', 'patient3@clinic.test', '0500000007', RoleName::Patient);

        // Patient 3 is restricted (2 no-shows). These columns are not mass assignable, so forceFill is used.
        $patient3->forceFill([
            'restricted_at' => now()->subDay(),
            'restricted_until' => now()->addDays(13),
        ])->save();

        // ---------- 5. Appointments ----------

        // Patient 2: a past COMPLETED appointment with Doctor 1, with a medical record
        $completed = $this->appointment(
            $patient2,
            $doctor1,
            $orthodontics,
            Carbon::now()->previous(Carbon::SUNDAY)->setTime(11, 0),
            AppointmentStatus::Completed
        );
        $completed->forceFill(['checked_in_at' => $completed->starts_at])->save();

        MedicalRecord::firstOrCreate(
            ['appointment_id' => $completed->id],
            [
                'doctor_id' => $doctor1->id,
                'diagnosis' => 'Mild crowding of the lower front teeth.',
                'prescription' => 'Ibuprofen 400mg after meals if needed.',
                'procedures' => 'Examination and X-ray. Braces plan prepared.',
                'notes' => 'Internal note: patient prefers morning visits.',
            ]
        );

        // Patient 3: two NO-SHOW appointments with Doctor 2 in the last 60 days (reason for the restriction)
        $this->appointment(
            $patient3,
            $doctor2,
            $implants,
            Carbon::now()->previous(Carbon::MONDAY)->setTime(9, 0),
            AppointmentStatus::NoShow
        );
        $this->appointment(
            $patient3,
            $doctor2,
            $implants,
            Carbon::now()->previous(Carbon::WEDNESDAY)->setTime(9, 45),
            AppointmentStatus::NoShow
        );

        // Patient 1: two upcoming appointments
        $this->appointment(
            $patient1,
            $doctor1,
            $orthodontics,
            Carbon::now()->next(Carbon::SUNDAY)->setTime(11, 0),
            AppointmentStatus::Confirmed
        );
        $this->appointment(
            $patient1,
            $doctor2,
            $implants,
            Carbon::now()->next(Carbon::MONDAY)->setTime(10, 30),
            AppointmentStatus::Pending
        );

        // Patient 1: an ARRIVED appointment (started 30 minutes ago) so that the doctor can write
        // the medical record in the demo. Saving the record completes the appointment.
        $arrived = $this->appointment(
            $patient1,
            $doctor1,
            $orthodontics,
            Carbon::now()->subMinutes(30),
            AppointmentStatus::Arrived
        );
        $arrived->forceFill(['checked_in_at' => Carbon::now()->subMinutes(25)])->save();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    // ---------- Helper methods ----------

    private function specialty(string $name, string $description): Specialty
    {
        return Specialty::firstOrCreate(['name' => $name], ['description' => $description]);
    }

    /** Creates the user once (matched by email) and gives him the role. */
    private function user(string $name, string $email, string $phone, RoleName $role): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => $phone,
                'password' => self::PASSWORD, // hashed automatically by the model cast
            ]
        );

        $user->syncRoles([$role->value]);

        return $user;
    }

    private function doctor(User $user, int $duration, string $bio): Doctor
    {
        return Doctor::firstOrCreate(
            ['user_id' => $user->id],
            ['appointment_duration' => $duration, 'bio' => $bio]
        );
    }

    /** Creates one schedule row per working day. $days uses Carbon constants (Sunday = 0). */
    private function schedule(Doctor $doctor, array $days, string $start, string $end): void
    {
        foreach ($days as $day) {
            DoctorSchedule::updateOrCreate(
                ['doctor_id' => $doctor->id, 'day_of_week' => $day],
                ['start_time' => $start, 'end_time' => $end]
            );
        }
    }

    private function appointment(
        User $patient,
        Doctor $doctor,
        Specialty $specialty,
        Carbon $startsAt,
        AppointmentStatus $status
    ): Appointment {
        return Appointment::firstOrCreate(
            [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'starts_at' => $startsAt,
            ],
            [
                'specialty_id' => $specialty->id,
                'created_by' => $patient->id,
                'ends_at' => $startsAt->copy()->addMinutes($doctor->appointment_duration),
                'status' => $status,
            ]
        );
    }
}
