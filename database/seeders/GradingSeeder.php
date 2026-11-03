<?php

namespace Database\Seeders;

use App\Models\AcademicExam;
use App\Models\AcademicExamQuestion;
use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\HrEmployee;
use App\Models\StudentEnrollment;
use App\Models\StudentExamResult;
use App\Models\StudentTermResult;
use App\Models\User;
use Illuminate\Database\Seeder;

class GradingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $grade = AcademicGrade::where('level', 1)->first();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->first();
        $mathSubject = AcademicSubject::where('code', 'MATH-101')->first();
        $physSubject = AcademicSubject::where('code', 'PHYS-101')->first();
        $mathTeacher = HrEmployee::where('employee_number', 'EMP-1001')->first();
        $sciTeacher = HrEmployee::where('employee_number', 'EMP-1002')->first();
        $admin = User::where('email', 'admin@noon.test')->first();

        if (! $grade || ! $section || ! $mathSubject || ! $mathTeacher) {
            return;
        }

        // 1. Published Monthly Exam
        $mathExam = AcademicExam::firstOrCreate(
            [
                'title' => 'امتحان الشهر الأول - الرياضيات (الجبر والهندسة)',
                'academic_section_id' => $section->id,
                'academic_subject_id' => $mathSubject->id,
            ],
            [
                'academic_grade_id' => $grade->id,
                'hr_employee_id' => $mathTeacher->id,
                'exam_type' => 'monthly',
                'max_score' => 100.00,
                'exam_date' => now()->subDays(7)->toDateString(),
                'duration_minutes' => 60,
                'academic_year' => '2026-2027',
                'semester' => 'الفصل الأول',
                'status' => 'published',
                'created_by' => $admin?->id,
            ]
        );

        // Questions for the Math Exam
        AcademicExamQuestion::firstOrCreate(
            [
                'academic_exam_id' => $mathExam->id,
                'question_text' => 'ما هو ميل الخط المستقيم المار بالنقطتين (2, 3) و (4, 7)؟',
            ],
            [
                'question_type' => 'mcq',
                'options' => ['1', '2', '3', '4'],
                'correct_answer' => '2',
                'score' => 20.00,
            ]
        );

        AcademicExamQuestion::firstOrCreate(
            [
                'academic_exam_id' => $mathExam->id,
                'question_text' => 'مجموع قياسات زوايا المثلث الداخلية يساوي 180 درجة دائماً في الهندسة الإقليدية.',
            ],
            [
                'question_type' => 'true_false',
                'options' => ['صح', 'خطأ'],
                'correct_answer' => 'صح',
                'score' => 20.00,
            ]
        );

        AcademicExamQuestion::firstOrCreate(
            [
                'academic_exam_id' => $mathExam->id,
                'question_text' => 'أوجد مجموعة حل المعادلة التربيعية: س^2 - 5س + 6 = 0 موضحاً خطوات الحل بالتفصيل.',
            ],
            [
                'question_type' => 'essay',
                'options' => null,
                'correct_answer' => 'س = 2 أو س = 3',
                'score' => 60.00,
            ]
        );

        // Student Results for Math Exam
        $yousef = User::where('email', 'student.yousef@noon.test')->first();
        $reem = User::where('email', 'student.reem@noon.test')->first();
        $teacherUser = $mathTeacher->user;

        $enrollmentYousef = $yousef ? StudentEnrollment::where('user_id', $yousef->id)->first() : null;
        $enrollmentReem = $reem ? StudentEnrollment::where('user_id', $reem->id)->first() : null;

        if ($enrollmentYousef) {
            StudentExamResult::firstOrCreate(
                [
                    'academic_exam_id' => $mathExam->id,
                    'student_enrollment_id' => $enrollmentYousef->id,
                ],
                [
                    'score_obtained' => 92.00,
                    'grade_letter' => 'A',
                    'remarks' => 'مستوى متميز وإجابات نموذجية في المسائل المقالية',
                    'graded_by' => $teacherUser?->id,
                    'graded_at' => now()->subDays(6),
                    'is_published' => true,
                ]
            );

            // Cumulative term result
            StudentTermResult::firstOrCreate(
                [
                    'student_enrollment_id' => $enrollmentYousef->id,
                    'academic_year' => '2026-2027',
                    'semester' => 'الفصل الأول',
                ],
                [
                    'total_score' => 92.00,
                    'average' => 92.00,
                    'gpa' => 3.75,
                    'rank_in_section' => 2,
                    'status' => 'passed',
                    'computed_at' => now()->subDays(1),
                ]
            );
        }

        if ($enrollmentReem) {
            StudentExamResult::firstOrCreate(
                [
                    'academic_exam_id' => $mathExam->id,
                    'student_enrollment_id' => $enrollmentReem->id,
                ],
                [
                    'score_obtained' => 98.00,
                    'grade_letter' => 'A+',
                    'remarks' => 'أداء فائق وتفكير إبداعي في خطوات الحل',
                    'graded_by' => $teacherUser?->id,
                    'graded_at' => now()->subDays(6),
                    'is_published' => true,
                ]
            );

            // Cumulative term result
            StudentTermResult::firstOrCreate(
                [
                    'student_enrollment_id' => $enrollmentReem->id,
                    'academic_year' => '2026-2027',
                    'semester' => 'الفصل الأول',
                ],
                [
                    'total_score' => 98.00,
                    'average' => 98.00,
                    'gpa' => 4.00,
                    'rank_in_section' => 1,
                    'status' => 'passed',
                    'computed_at' => now()->subDays(1),
                ]
            );
        }

        // 2. Draft Physics Quiz (Unpublished)
        if ($physSubject && $sciTeacher) {
            AcademicExam::firstOrCreate(
                [
                    'title' => 'اختبار تشخيصي قصير - فيزياء الحركة',
                    'academic_section_id' => $section->id,
                    'academic_subject_id' => $physSubject->id,
                ],
                [
                    'academic_grade_id' => $grade->id,
                    'hr_employee_id' => $sciTeacher->id,
                    'exam_type' => 'quiz',
                    'max_score' => 20.00,
                    'exam_date' => now()->addDays(2)->toDateString(),
                    'duration_minutes' => 30,
                    'academic_year' => '2026-2027',
                    'semester' => 'الفصل الأول',
                    'status' => 'draft',
                    'created_by' => $admin?->id,
                ]
            );
        }
    }
}
