<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicSection;
use App\Models\AuditLog;
use App\Models\HrAttendance;
use App\Models\HrEmployee;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $date = $request->date('date')?->toDateString() ?? today()->toDateString();
        $sectionQuery = AcademicSection::query()
            ->where('is_active', true)
            ->with('grade')
            ->orderBy('academic_grade_id')
            ->orderBy('name');

        if ($user->isTeacher()) {
            $employeeId = $user->employeeProfile?->id;
            abort_unless($employeeId, 403);
            $sectionQuery->whereHas(
                'subjects',
                fn (Builder $query) => $query->where('academic_section_subject.hr_employee_id', $employeeId)
            );
        }

        $sections = $sectionQuery->get();
        $selectedSection = $sections->firstWhere('id', $request->integer('section_id'));
        $enrollments = $selectedSection
            ? $selectedSection->enrollments()
                ->with('user')
                ->where('status', 'active')
                ->where('academic_year', $selectedSection->academic_year)
                ->orderBy('id')
                ->get()
            : collect();

        $studentAttendance = $selectedSection
            ? StudentAttendance::query()
                ->where('academic_section_id', $selectedSection->id)
                ->whereDate('date', $date)
                ->whereNull('academic_timetable_slot_id')
                ->get()
                ->keyBy('student_enrollment_id')
            : collect();

        return view('dashboard.admin.attendance.index', [
            'date' => $date,
            'sections' => $sections,
            'selectedSection' => $selectedSection,
            'enrollments' => $enrollments,
            'studentAttendance' => $studentAttendance,
            'employees' => $user->isAdmin()
                ? HrEmployee::query()->where('status', 'active')->orderBy('first_name')->get()
                : collect(),
            'employeeAttendance' => $user->isAdmin()
                ? HrAttendance::query()->with('employee')->whereDate('date', $date)->get()->keyBy('hr_employee_id')
                : collect(),
        ]);
    }

    public function mine(Request $request): View
    {
        $user = $request->user();
        $query = StudentAttendance::query()
            ->with(['enrollment.user', 'section', 'timetableSlot.subject'])
            ->latest('date');

        if ($user->isStudent()) {
            $query->whereHas('enrollment', fn (Builder $enrollments) => $enrollments->where('user_id', $user->id));
        } elseif ($user->isGuardian()) {
            $query->whereHas('enrollment.user.guardians', fn (Builder $guardians) => $guardians->whereKey($user->id));
        } else {
            abort(403);
        }

        return view('dashboard.attendance.mine', [
            'attendances' => $query->paginate(30),
        ]);
    }

    public function storeStudents(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_section_id' => ['required', 'exists:academic_sections,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'excused'])],
            'attendance.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $section = AcademicSection::findOrFail($validated['academic_section_id']);
        $this->authorizeSectionRecording($request, $section);

        DB::transaction(function () use ($validated, $section, $request): void {
            $enrollments = StudentEnrollment::query()
                ->where('academic_section_id', $section->id)
                ->where('academic_year', $section->academic_year)
                ->where('status', 'active')
                ->whereIn('id', array_keys($validated['attendance']))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($enrollments->count() !== count($validated['attendance'])) {
                throw ValidationException::withMessages([
                    'attendance' => 'تتضمن القائمة طالباً غير مقيد في هذه الشعبة والسنة الدراسية.',
                ]);
            }

            foreach ($validated['attendance'] as $enrollmentId => $record) {
                StudentAttendance::updateOrCreate(
                    [
                        'student_enrollment_id' => $enrollmentId,
                        'date' => $validated['date'],
                        'academic_timetable_slot_id' => null,
                    ],
                    [
                        'academic_section_id' => $section->id,
                        'status' => $record['status'],
                        'notes' => $record['notes'] ?? null,
                        'recorded_by' => $request->user()->getSchoolActorId(),
                    ]
                );
            }

            AuditLog::log('student_attendance_recorded', $section, null, [
                'date' => $validated['date'],
                'records_count' => count($validated['attendance']),
            ]);
        });

        return back()->with('success', 'تم حفظ سجل حضور الطلاب.');
    }

    public function storeEmployees(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'leave'])],
            'attendance.*.check_in_time' => ['nullable', 'date_format:H:i'],
            'attendance.*.check_out_time' => ['nullable', 'date_format:H:i'],
            'attendance.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $employees = HrEmployee::query()
                ->where('status', 'active')
                ->whereIn('id', array_keys($validated['attendance']))
                ->get()
                ->keyBy('id');

            if ($employees->count() !== count($validated['attendance'])) {
                throw ValidationException::withMessages([
                    'attendance' => 'تتضمن القائمة موظفاً غير نشط أو غير موجود.',
                ]);
            }

            foreach ($validated['attendance'] as $employeeId => $record) {
                HrAttendance::updateOrCreate(
                    ['hr_employee_id' => $employeeId, 'date' => $validated['date']],
                    [
                        'status' => $record['status'],
                        'check_in_time' => $record['check_in_time'] ?? null,
                        'check_out_time' => $record['check_out_time'] ?? null,
                        'notes' => $record['notes'] ?? null,
                    ]
                );
            }

            AuditLog::log('hr_attendance_recorded', null, null, [
                'date' => $validated['date'],
                'records_count' => count($validated['attendance']),
                'recorded_by' => $request->user()->getSchoolActorId(),
            ]);
        });

        return back()->with('success', 'تم حفظ سجل حضور الموظفين.');
    }

    private function authorizeSectionRecording(Request $request, AcademicSection $section): void
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return;
        }

        $employeeId = $user->employeeProfile?->id;
        abort_unless(
            $user->isTeacher()
                && $employeeId
                && $section->subjects()->wherePivot('hr_employee_id', $employeeId)->exists(),
            403
        );
    }
}
