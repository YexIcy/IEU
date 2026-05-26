<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AcademicSetupSeeder::class,
            PermissionSeeder::class,
            AcademicPeriodsSeeder::class,
            SoftwareDevelopmentProgramSeeder::class,
            BusinessDataScienceProgramSeeder::class,
            AccountingAndFinanceProgramSeeder::class,
            InformationSystemsTechnologyProgramSeeder::class,
        ]);
    }
}
