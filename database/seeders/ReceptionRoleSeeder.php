<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reception role.
 * Can see and manage appointments, but has NO medical-records permissions.
 */
class ReceptionRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate([
            'name' => RoleName::Reception->value,
            'guard_name' => 'api',
        ]);

        $role->syncPermissions([
            'specialties.view',
            'doctors.view',
            'slots.view',
            'patients.view',
            'patients.create',
            'appointments.book-for-patient',
            'appointments.view-all',
            'appointments.confirm',
            'appointments.cancel-any',
            'appointments.check-in',
            'appointments.mark-no-show',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
