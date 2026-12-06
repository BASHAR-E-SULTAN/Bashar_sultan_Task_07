<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Doctor role.
 * A doctor sees only his own schedule and writes medical records
 * for his own appointments (the ownership check is done later by a Policy).
 */
class DoctorRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate([
            'name' => RoleName::Doctor->value,
            'guard_name' => 'api',
        ]);

        $role->syncPermissions([
            'specialties.view',
            'doctors.view',
            'slots.view',
            'appointments.view-schedule',
            'medical-records.view',
            'medical-records.write',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
