<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every permission of the system (see ANALYSIS.md section 3).
 * Safe to run many times: firstOrCreate never creates duplicates.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear Spatie's cache so old data is never used
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Roles and permissions management
            'roles.view',
            'permissions.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.permissions.add',
            'roles.permissions.revoke',
            'users.assign-role',

            // Specialties
            'specialties.view',
            'specialties.manage',

            // Doctors
            'doctors.view',
            'doctors.manage',
            'doctors.sync-specialties',
            'doctors.manage-schedule',

            // Available slots
            'slots.view',

            // Patients
            'patients.view',
            'patients.create',
            'patients.unrestrict',

            // Appointments
            'appointments.book-own',
            'appointments.book-for-patient',
            'appointments.view-own',
            'appointments.view-schedule',
            'appointments.view-all',
            'appointments.confirm',
            'appointments.cancel-own',
            'appointments.cancel-any',
            'appointments.check-in',
            'appointments.mark-no-show',

            // Medical records
            'medical-records.view',
            'medical-records.write',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'api', // must match the JWT guard
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
