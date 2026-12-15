<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            AdminUserSeeder::class,
            DemoDataSeeder::class,
            DemoPhase3Seeder::class,
            DemoPhase4Seeder::class,
            DemoPhase5Seeder::class,
            FrontOfficeHrDemoSeeder::class,
            FinanceAmbulanceDemoSeeder::class,
            VitalReferralDemoSeeder::class,
        ]);
    }
}
