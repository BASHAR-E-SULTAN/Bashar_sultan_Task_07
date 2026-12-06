<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeders run in this order: permissions first, then roles, then demo data
     * (the demo users need the roles to already exist).
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            AdminRoleSeeder::class,
            ReceptionRoleSeeder::class,
            DoctorRoleSeeder::class,
            PatientRoleSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
