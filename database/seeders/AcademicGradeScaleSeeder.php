<?php

namespace Database\Seeders;

use App\Models\AcademicGradeScale;
use Illuminate\Database\Seeder;

class AcademicGradeScaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $scales = [
            [
                'min_score' => 95.00,
                'max_score' => 100.00,
                'grade_letter' => 'A+',
                'gpa_points' => 4.00,
                'description' => 'ممتاز مرتفع',
            ],
            [
                'min_score' => 90.00,
                'max_score' => 94.99,
                'grade_letter' => 'A',
                'gpa_points' => 3.75,
                'description' => 'ممتاز',
            ],
            [
                'min_score' => 85.00,
                'max_score' => 89.99,
                'grade_letter' => 'B+',
                'gpa_points' => 3.50,
                'description' => 'جيد جداً مرتفع',
            ],
            [
                'min_score' => 80.00,
                'max_score' => 84.99,
                'grade_letter' => 'B',
                'gpa_points' => 3.00,
                'description' => 'جيد جداً',
            ],
            [
                'min_score' => 75.00,
                'max_score' => 79.99,
                'grade_letter' => 'C+',
                'gpa_points' => 2.50,
                'description' => 'جيد مرتفع',
            ],
            [
                'min_score' => 70.00,
                'max_score' => 74.99,
                'grade_letter' => 'C',
                'gpa_points' => 2.00,
                'description' => 'جيد',
            ],
            [
                'min_score' => 60.00,
                'max_score' => 69.99,
                'grade_letter' => 'D',
                'gpa_points' => 1.00,
                'description' => 'مقبول',
            ],
            [
                'min_score' => 0.00,
                'max_score' => 59.99,
                'grade_letter' => 'F',
                'gpa_points' => 0.00,
                'description' => 'راسب',
            ],
        ];

        foreach ($scales as $scale) {
            AcademicGradeScale::firstOrCreate(
                ['grade_letter' => $scale['grade_letter'], 'academic_grade_id' => null],
                $scale
            );
        }
    }
}
