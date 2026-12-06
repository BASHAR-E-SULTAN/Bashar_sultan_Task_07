<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Admin role (the clinic manager).
 * The admin has NO medical-records permissions on purpose.
 */
class AdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate([
            'name' => RoleName::Admin->value,
            'guard_name' => 'api',
        ]);

        // syncPermissions replaces all permissions of the role with this list
        $role->syncPermissions([
            'roles.view',
            'permissions.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.permissions.add',
            'roles.permissions.revoke',
            'users.assign-role',
            'specialties.view',
            'specialties.manage',
            'doctors.view',
            'doctors.manage',
            'doctors.sync-specialties',
            'doctors.manage-schedule',
            'slots.view',
            'patients.view',
            'patients.create',
            'patients.unrestrict',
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
