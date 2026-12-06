<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Patient role.
 * A patient works only with his own data (ownership is checked later by Policies).
 */
class PatientRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate([
            'name' => RoleName::Patient->value,
            'guard_name' => 'api',
        ]);

        $role->syncPermissions([
            'specialties.view',
            'doctors.view',
            'slots.view',
            'patients.view',          // own profile only
            'appointments.book-own',
            'appointments.view-own',
            'appointments.cancel-own',
            'medical-records.view',   // own completed appointment only
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
