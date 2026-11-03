<?php

namespace Database\Seeders;

use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\AcademicTimetable;
use App\Models\AcademicTimetableSlot;
use App\Models\HrEmployee;
use App\Models\User;
use Illuminate\Database\Seeder;

class TimetableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $grade = AcademicGrade::where('level', 1)->first();
        $section = AcademicSection::where('name', 'الشعبة (أ)')->first();
        $admin = User::where('email', 'admin@noon.test')->first();

        if (! $grade || ! $section) {
            return;
        }

        $math = AcademicSubject::where('code', 'MATH-101')->first();
        $phys = AcademicSubject::where('code', 'PHYS-101')->first();
        $arab = AcademicSubject::where('code', 'ARAB-101')->first();
        $eng = AcademicSubject::where('code', 'ENG-101')->first();

        $mathTeacher = HrEmployee::where('employee_number', 'EMP-1001')->first();
        $sciTeacher = HrEmployee::where('employee_number', 'EMP-1002')->first();
        $arabTeacher = HrEmployee::where('employee_number', 'EMP-1003')->first();
        $engTeacher = HrEmployee::where('employee_number', 'EMP-1004')->first();

        // 1. Primary Active Timetable
        $activeTimetable = AcademicTimetable::firstOrCreate(
            [
                'academic_section_id' => $section->id,
                'name' => 'الخطة الدراسية الأساسية - الفصل الأول (المعتمدة)',
                'academic_year' => '2026-2027',
                'semester' => 'الفصل الأول',
            ],
            [
                'academic_grade_id' => $grade->id,
                'status' => 'active',
                'is_default' => true,
                'created_by' => $admin?->id,
            ]
        );

        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];
        $schedulePattern = [
            1 => ['subject' => $math, 'teacher' => $mathTeacher, 'start' => '07:30:00', 'end' => '08:15:00', 'room' => 'قاعة 101', 'break' => false],
            2 => ['subject' => $phys, 'teacher' => $sciTeacher, 'start' => '08:20:00', 'end' => '09:05:00', 'room' => 'مختبر الفيزياء', 'break' => false],
            3 => ['subject' => $arab, 'teacher' => $arabTeacher, 'start' => '09:10:00', 'end' => '09:55:00', 'room' => 'قاعة 101', 'break' => false],
            4 => ['subject' => null, 'teacher' => null, 'start' => '09:55:00', 'end' => '10:30:00', 'room' => null, 'break' => true],
            5 => ['subject' => $eng, 'teacher' => $engTeacher, 'start' => '10:30:00', 'end' => '11:15:00', 'room' => 'قاعة 101', 'break' => false],
            6 => ['subject' => $math, 'teacher' => $mathTeacher, 'start' => '11:20:00', 'end' => '12:05:00', 'room' => 'قاعة 101', 'break' => false],
        ];

        foreach ($days as $day) {
            foreach ($schedulePattern as $periodNumber => $slotData) {
                AcademicTimetableSlot::firstOrCreate(
                    [
                        'academic_timetable_id' => $activeTimetable->id,
                        'day_of_week' => $day,
                        'period_number' => $periodNumber,
                    ],
                    [
                        'start_time' => $slotData['start'],
                        'end_time' => $slotData['end'],
                        'academic_subject_id' => $slotData['subject']?->id,
                        'hr_employee_id' => $slotData['teacher']?->id,
                        'academic_section_id' => $section->id,
                        'room' => $slotData['room'],
                        'is_break' => $slotData['break'],
                    ]
                );
            }
        }

        // 2. Draft Alternative Plan (Plan B)
        AcademicTimetable::firstOrCreate(
            [
                'academic_section_id' => $section->id,
                'name' => 'مسودة الخطة البديلة (الخطة B)',
                'academic_year' => '2026-2027',
                'semester' => 'الفصل الأول',
            ],
            [
                'academic_grade_id' => $grade->id,
                'status' => 'draft',
                'is_default' => false,
                'created_by' => $admin?->id,
            ]
        );
    }
}
