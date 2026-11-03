<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicTimetable;
use App\Models\FeeInvoice;
use App\Models\StudentAttendance;
use App\Models\StudentExamResult;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Student Dashboard Controller
 *
 * Provides the student's personal dashboard with enrollment and academic information.
 */
class StudentDashboardController extends Controller
{
    /**
     * Display the student dashboard.
     */
    public function index(): View
    {
        $user = Auth::user();
        $enrollment = $user->activeEnrollment()
            ->with(['section.grade', 'termResults', 'documents.document'])
            ->first();

        $stats = [
            'enrollment' => $enrollment,
            'section' => $enrollment?->section,
            'grade' => $enrollment?->section?->grade,
            'attendance_present' => $enrollment
                ? StudentAttendance::where('student_enrollment_id', $enrollment->id)->where('status', 'present')->count()
                : 0,
            'attendance_absent' => $enrollment
                ? StudentAttendance::where('student_enrollment_id', $enrollment->id)->where('status', 'absent')->count()
                : 0,
            'unpaid_invoices' => $enrollment
                ? FeeInvoice::where('student_enrollment_id', $enrollment->id)->whereIn('status', ['unpaid', 'partial'])->count()
                : 0,
            'term_results' => $enrollment?->termResults ?? collect(),
            'exam_results' => $enrollment
                ? StudentExamResult::query()
                    ->with(['exam.subject'])
                    ->where('student_enrollment_id', $enrollment->id)
                    ->where('is_published', true)
                    ->latest('graded_at')
                    ->get()
                : collect(),
            'timetable' => $enrollment
                ? AcademicTimetable::query()
                    ->with(['slots.subject', 'slots.teacher'])
                    ->where('academic_section_id', $enrollment->academic_section_id)
                    ->where('academic_year', $enrollment->academic_year)
                    ->where('status', 'active')
                    ->where('is_default', true)
                    ->first()
                : null,
        ];

        return view('dashboard.student.index', compact('stats'));
    }
}
