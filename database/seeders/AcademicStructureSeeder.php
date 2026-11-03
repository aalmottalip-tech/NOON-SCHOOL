<?php

namespace Database\Seeders;

use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\HrEmployee;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Grades
        $grade1 = AcademicGrade::firstOrCreate(
            ['level' => 1],
            [
                'name' => 'الصف الأول الثانوي',
                'description' => 'المرحلة الثانوية - السنة المشتركة الأولى',
                'is_active' => true,
            ]
        );

        $grade2 = AcademicGrade::firstOrCreate(
            ['level' => 2],
            [
                'name' => 'الصف الثاني الثانوي',
                'description' => 'المرحلة الثانوية - مسار العلوم الطبيعية والتقنية',
                'is_active' => true,
            ]
        );

        $grade3 = AcademicGrade::firstOrCreate(
            ['level' => 3],
            [
                'name' => 'الصف الثالث الثانوي',
                'description' => 'المرحلة الثانوية - مسار التخرج المتقدم',
                'is_active' => true,
            ]
        );

        // 2. Sections
        $sec1A = AcademicSection::firstOrCreate(
            [
                'academic_grade_id' => $grade1->id,
                'name' => 'الشعبة (أ)',
                'academic_year' => '2026-2027',
            ],
            [
                'capacity' => 30,
                'current_enrollment' => 2,
                'is_active' => true,
            ]
        );

        $sec1B = AcademicSection::firstOrCreate(
            [
                'academic_grade_id' => $grade1->id,
                'name' => 'الشعبة (ب)',
                'academic_year' => '2026-2027',
            ],
            [
                'capacity' => 30,
                'current_enrollment' => 0,
                'is_active' => true,
            ]
        );

        $sec2A = AcademicSection::firstOrCreate(
            [
                'academic_grade_id' => $grade2->id,
                'name' => 'الشعبة (أ)',
                'academic_year' => '2026-2027',
            ],
            [
                'capacity' => 30,
                'current_enrollment' => 1,
                'is_active' => true,
            ]
        );

        // 3. Subjects
        $mathTeacher = HrEmployee::where('employee_number', 'EMP-1001')->first();
        $sciTeacher = HrEmployee::where('employee_number', 'EMP-1002')->first();
        $arabTeacher = HrEmployee::where('employee_number', 'EMP-1003')->first();
        $engTeacher = HrEmployee::where('employee_number', 'EMP-1004')->first();

        $subjectsData = [
            [
                'grade_id' => $grade1->id,
                'name' => 'الرياضيات 1',
                'code' => 'MATH-101',
                'description' => 'الجبر والهندسة التحليلية وحساب المثلثات',
                'max_weekly_periods' => 5,
                'teacher' => $mathTeacher,
            ],
            [
                'grade_id' => $grade1->id,
                'name' => 'الفيزياء العامة 1',
                'code' => 'PHYS-101',
                'description' => 'ميكانيكا الحركة، قوانين نيوتن، والطاقة',
                'max_weekly_periods' => 4,
                'teacher' => $sciTeacher,
            ],
            [
                'grade_id' => $grade1->id,
                'name' => 'اللغة العربية (الكفايات اللغوية 1)',
                'code' => 'ARAB-101',
                'description' => 'النحو التطبيقي، البلاغة، والقراءة النقدية',
                'max_weekly_periods' => 4,
                'teacher' => $arabTeacher,
            ],
            [
                'grade_id' => $grade1->id,
                'name' => 'اللغة الإنجليزية 1',
                'code' => 'ENG-101',
                'description' => 'مهارات القراءة المتقدمة والكتابة الأكاديمية والمحادثة',
                'max_weekly_periods' => 4,
                'teacher' => $engTeacher,
            ],
        ];

        foreach ($subjectsData as $sData) {
            $subject = AcademicSubject::firstOrCreate(
                ['code' => $sData['code']],
                [
                    'academic_grade_id' => $sData['grade_id'],
                    'name' => $sData['name'],
                    'description' => $sData['description'],
                    'max_weekly_periods' => $sData['max_weekly_periods'],
                ]
            );

            // Assign teacher to subject
            if ($sData['teacher']) {
                $subject->teachers()->syncWithoutDetaching([$sData['teacher']->id]);

                // Assign subject to section 1A with assigned teacher
                $sec1A->subjects()->syncWithoutDetaching([
                    $subject->id => [
                        'hr_employee_id' => $sData['teacher']->id,
                        'academic_year' => '2026-2027',
                    ],
                ]);
            }
        }

        // 4. Student Enrollments
        $studentYousef = User::where('email', 'student.yousef@noon.test')->first();
        $studentReem = User::where('email', 'student.reem@noon.test')->first();
        $studentKhalid = User::where('email', 'student.khalid@noon.test')->first();

        if ($studentYousef) {
            StudentEnrollment::firstOrCreate(
                [
                    'user_id' => $studentYousef->id,
                    'academic_year' => '2026-2027',
                ],
                [
                    'academic_section_id' => $sec1A->id,
                    'enrollment_date' => '2026-08-25',
                    'status' => 'active',
                ]
            );
        }

        if ($studentReem) {
            StudentEnrollment::firstOrCreate(
                [
                    'user_id' => $studentReem->id,
                    'academic_year' => '2026-2027',
                ],
                [
                    'academic_section_id' => $sec1A->id,
                    'enrollment_date' => '2026-08-25',
                    'status' => 'active',
                ]
            );
        }

        if ($studentKhalid) {
            StudentEnrollment::firstOrCreate(
                [
                    'user_id' => $studentKhalid->id,
                    'academic_year' => '2026-2027',
                ],
                [
                    'academic_section_id' => $sec2A->id,
                    'enrollment_date' => '2026-08-25',
                    'status' => 'active',
                ]
            );
        }
    }
}
