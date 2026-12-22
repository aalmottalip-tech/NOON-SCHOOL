<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\AcademicTimetable;
use App\Models\AcademicTimetableConflict;
use App\Models\AcademicTimetableSlot;
use App\Models\AuditLog;
use App\Models\HrEmployee;
use App\Models\HrTeacherAvailability;
use App\Models\TimetableChangeRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminTimetableController extends Controller
{
    private const DAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];

    public function index(): View
    {
        return view('dashboard.admin.timetable.index', [
            'timetables' => AcademicTimetable::query()
                ->with(['grade', 'section', 'slots.subject', 'slots.teacher', 'conflicts'])
                ->latest()
                ->paginate(10),
            'grades' => AcademicGrade::query()->where('is_active', true)->orderBy('level')->get(),
            'sections' => AcademicSection::query()->where('is_active', true)->with('grade')->orderBy('academic_grade_id')->get(),
            'subjects' => AcademicSubject::query()->with('grade')->orderBy('name')->get(),
            'teachers' => HrEmployee::query()->where('status', 'active')->orderBy('first_name')->get(),
            'availabilities' => HrTeacherAvailability::query()->with('teacher')->latest()->limit(30)->get(),
            'changeRequests' => TimetableChangeRequest::query()->with(['timetable.section', 'teacher', 'reviewer'])->latest()->limit(30)->get(),
        ]);
    }

    public function mine(Request $request): View
    {
        $user = $request->user();
        $query = AcademicTimetable::query()
            ->where('status', 'active')
            ->with(['grade', 'section', 'slots.subject', 'slots.teacher']);

        if ($user->isTeacher()) {
            $employeeId = $user->employeeProfile?->id;
            abort_unless($employeeId, 403);
            $query->whereHas('slots', fn (Builder $slots) => $slots->where('hr_employee_id', $employeeId));
        } elseif ($user->isStudent()) {
            $sectionId = $user->activeEnrollment?->academic_section_id;
            $query->where('academic_section_id', $sectionId ?? 0);
        } elseif ($user->isGuardian()) {
            $sectionIds = $user->children()
                ->with('activeEnrollment')
                ->get()
                ->pluck('activeEnrollment.academic_section_id')
                ->filter()
                ->unique();
            $query->whereIn('academic_section_id', $sectionIds);
        } else {
            abort(403);
        }

        $timetables = $query->orderBy('academic_grade_id')->orderBy('academic_section_id')->get();
        foreach ($timetables as $timetable) {
            $this->authorize('view', $timetable);
        }

        return view('dashboard.timetable.mine', compact('timetables'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_grade_id' => ['required', 'exists:academic_grades,id'],
            'academic_section_id' => ['required', 'exists:academic_sections,id'],
            'name' => ['required', 'string', 'max:255'],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'semester' => ['required', 'string', 'max:100'],
        ]);

        $section = AcademicSection::findOrFail($validated['academic_section_id']);
        if (
            $section->academic_grade_id !== (int) $validated['academic_grade_id']
            || $section->academic_year !== $validated['academic_year']
        ) {
            return back()->withErrors(['academic_section_id' => 'يجب أن يتطابق الصف والسنة الدراسية مع الشعبة المختارة.'])->withInput();
        }

        $timetable = AcademicTimetable::create($validated + [
            'status' => 'draft',
            'is_default' => false,
            'created_by' => $request->user()->getSchoolActorId(),
        ]);
        AuditLog::log('academic_timetable_created', $timetable, null, $timetable->only(['name', 'academic_section_id', 'academic_year', 'semester']));

        return back()->with('success', 'تم إنشاء نسخة جدول دراسي كمسودة.');
    }

    public function storeSlot(Request $request, AcademicTimetable $timetable): RedirectResponse
    {
        abort_unless($timetable->status === 'draft', 404);

        $validated = $request->validate([
            'day_of_week' => ['required', Rule::in(self::DAYS)],
            'period_number' => ['required', 'integer', 'min:1', 'max:12'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'academic_subject_id' => ['nullable', 'exists:academic_subjects,id'],
            'hr_employee_id' => ['nullable', 'exists:hr_employees,id'],
            'room' => ['nullable', 'string', 'max:100'],
            'is_break' => ['nullable', 'boolean'],
        ]);

        $isBreak = $request->boolean('is_break');
        if (! $isBreak && (! $validated['academic_subject_id'] || ! $validated['hr_employee_id'])) {
            return back()->withErrors(['academic_subject_id' => 'حدد المادة والمعلم للحصة غير الاستراحة.'])->withInput();
        }

        if ($isBreak && ($validated['academic_subject_id'] || $validated['hr_employee_id'])) {
            return back()->withErrors(['is_break' => 'لا يمكن إسناد مادة أو معلم لفترة الاستراحة.'])->withInput();
        }

        if (
            isset($validated['academic_subject_id'])
            && AcademicSubject::whereKey($validated['academic_subject_id'])->value('academic_grade_id') !== $timetable->academic_grade_id
        ) {
            return back()->withErrors(['academic_subject_id' => 'المادة المحددة لا تتبع الصف الدراسي للجدول.'])->withInput();
        }

        if (AcademicTimetableSlot::where('academic_timetable_id', $timetable->id)
            ->where('day_of_week', $validated['day_of_week'])
            ->where('period_number', $validated['period_number'])
            ->exists()) {
            return back()->withErrors(['period_number' => 'يوجد إدخال لهذه الحصة في اليوم والجدول المحددين.'])->withInput();
        }

        if (! empty($validated['hr_employee_id'])) {
            $availability = HrTeacherAvailability::query()
                ->where('hr_employee_id', $validated['hr_employee_id'])
                ->where('day_of_week', $validated['day_of_week'])
                ->where('period_number', $validated['period_number'])
                ->exists();

            if ($availability) {
                $this->recordConflict($timetable, 'teacher_unavailable', 'المعلم المحدد غير متاح في هذا اليوم والحصة.');

                return back()->withErrors(['hr_employee_id' => 'المعلم غير متاح في هذه الحصة، وتم تسجيل التعارض.'])->withInput();
            }

            $overlap = AcademicTimetableSlot::query()
                ->where('hr_employee_id', $validated['hr_employee_id'])
                ->where('day_of_week', $validated['day_of_week'])
                ->where('start_time', '<', $validated['end_time'])
                ->where('end_time', '>', $validated['start_time'])
                ->whereHas('timetable', function (Builder $query) use ($timetable): void {
                    $query->where('academic_year', $timetable->academic_year)
                        ->where('semester', $timetable->semester)
                        ->where('status', '!=', 'archived')
                        ->whereKeyNot($timetable->id);
                })
                ->exists();

            if ($overlap) {
                $this->recordConflict($timetable, 'teacher_double_booking', 'يوجد تعارض زمني للمعلم في جدول آخر.');

                return back()->withErrors(['hr_employee_id' => 'المعلم مرتبط بحصة متزامنة في جدول آخر، وتم تسجيل التعارض.'])->withInput();
            }
        }

        $slot = $timetable->slots()->create($validated + [
            'academic_section_id' => $timetable->academic_section_id,
            'is_break' => $isBreak,
        ]);
        AuditLog::log('academic_timetable_slot_created', $slot, null, $slot->only([
            'day_of_week', 'period_number', 'academic_subject_id', 'hr_employee_id', 'room',
        ]));

        return back()->with('success', 'تمت إضافة الحصة إلى المسودة.');
    }

    public function destroySlot(AcademicTimetable $timetable, AcademicTimetableSlot $slot): RedirectResponse
    {
        abort_unless($timetable->status === 'draft' && $slot->academic_timetable_id === $timetable->id, 404);
        $oldValues = $slot->only(['day_of_week', 'period_number', 'academic_subject_id', 'hr_employee_id']);
        $slot->delete();
        AuditLog::log('academic_timetable_slot_deleted', $timetable, $oldValues);

        return back()->with('success', 'تم حذف الحصة من المسودة.');
    }

    public function activate(AcademicTimetable $timetable): RedirectResponse
    {
        DB::transaction(function () use ($timetable): void {
            $lockedTimetable = AcademicTimetable::query()->lockForUpdate()->findOrFail($timetable->id);

            if ($lockedTimetable->status !== 'draft' || ! $lockedTimetable->slots()->exists()) {
                throw ValidationException::withMessages([
                    'timetable' => 'لا يمكن اعتماد جدول غير مسودة أو لا يحتوي على حصص.',
                ]);
            }

            if ($lockedTimetable->conflicts()->where('resolved', false)->exists()) {
                throw ValidationException::withMessages([
                    'timetable' => 'لا يمكن اعتماد جدول يتضمن تعارضات غير محلولة.',
                ]);
            }

            AcademicTimetable::query()
                ->where('academic_section_id', $lockedTimetable->academic_section_id)
                ->where('academic_year', $lockedTimetable->academic_year)
                ->where('semester', $lockedTimetable->semester)
                ->where('status', 'active')
                ->update(['status' => 'archived', 'is_default' => false]);

            $lockedTimetable->update(['status' => 'active', 'is_default' => true]);
            AuditLog::log('academic_timetable_activated', $lockedTimetable, null, [
                'academic_section_id' => $lockedTimetable->academic_section_id,
                'academic_year' => $lockedTimetable->academic_year,
                'semester' => $lockedTimetable->semester,
            ]);
        });

        return back()->with('success', 'تم اعتماد الجدول وأرشفة النسخة السابقة.');
    }

    public function storeAvailability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'day_of_week' => ['required', Rule::in(self::DAYS)],
            'period_number' => ['required', 'integer', 'min:1', 'max:12'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $availability = HrTeacherAvailability::create($validated);
        AuditLog::log('teacher_availability_blocked', $availability, null, $availability->only([
            'hr_employee_id', 'day_of_week', 'period_number', 'reason',
        ]));

        return back()->with('success', 'تم تسجيل عدم توافر المعلم.');
    }

    public function reviewChangeRequest(Request $request, TimetableChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($changeRequest->status !== 'pending') {
            return back()->withErrors(['status' => 'تمت مراجعة هذا الطلب مسبقاً.']);
        }

        $changeRequest->update([
            ...$validated,
            'reviewed_by' => $request->user()->getSchoolActorId(),
        ]);
        AuditLog::log('timetable_change_request_'.$validated['status'], $changeRequest, ['status' => 'pending'], $validated);

        return back()->with('success', $validated['status'] === 'approved' ? 'تمت الموافقة على الطلب.' : 'تم رفض الطلب.');
    }

    public function requestChange(Request $request, AcademicTimetable $timetable): RedirectResponse
    {
        $validated = $request->validate([
            'proposed_change' => ['required', 'string', 'max:2000'],
        ]);
        $employee = $request->user()->employeeProfile;
        abort_unless($request->user()->isTeacher() && $employee, 403);
        abort_unless($timetable->slots()->where('hr_employee_id', $employee->id)->exists(), 403);

        $changeRequest = $timetable->changeRequests()->create([
            'hr_employee_id' => $employee->id,
            'proposed_change' => $validated['proposed_change'],
        ]);
        AuditLog::log('timetable_change_requested', $changeRequest);

        return back()->with('success', 'تم إرسال طلب تعديل الجدول.');
    }

    private function recordConflict(AcademicTimetable $timetable, string $type, string $description): void
    {
        $conflict = AcademicTimetableConflict::create([
            'academic_timetable_id' => $timetable->id,
            'conflict_type' => $type,
            'description' => $description,
            'resolved' => false,
        ]);
        AuditLog::log('academic_timetable_conflict_detected', $conflict);
    }
}
