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
            RolePermissionSeeder::class,
            UserSeeder::class,
            HrDepartmentSeeder::class,
            HrEmployeeSeeder::class,
            AcademicStructureSeeder::class,
            AcademicGradeScaleSeeder::class,
            TimetableSeeder::class,
            FinanceSeeder::class,
            GradingSeeder::class,
            DocumentSeeder::class,
        ]);
    }
}
