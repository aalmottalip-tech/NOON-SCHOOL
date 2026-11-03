<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\AuditLog;
use App\Models\HrEmployee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAcademicController extends Controller
{
    public function index(): View
    {
        return view('dashboard.admin.academic.index', [
            'grades' => AcademicGrade::query()->withCount('sections')->orderBy('level')->get(),
            'sections' => AcademicSection::query()->with('grade')->withCount([
                'enrollments as active_enrollments_count' => fn ($query) => $query->where('status', 'active'),
            ])->orderBy('academic_year')->orderBy('academic_grade_id')->orderBy('name')->get(),
            'subjects' => AcademicSubject::query()->with(['grade', 'teachers.user'])->orderBy('name')->get(),
            'gradesForForms' => AcademicGrade::query()->orderBy('level')->get(),
            'teachers' => HrEmployee::query()->with('user')->where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function storeGrade(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'integer', 'min:1', 'max:20', 'unique:academic_grades,level'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $grade = AcademicGrade::create($validated + ['is_active' => true]);
        AuditLog::log('academic_grade_created', $grade, null, $grade->only(['name', 'level']));

        return back()->with('success', 'تمت إضافة الصف الدراسي.');
    }

    public function updateGrade(Request $request, AcademicGrade $grade): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'integer', 'min:1', 'max:20', Rule::unique('academic_grades', 'level')->ignore($grade->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $oldValues = $grade->only(['name', 'level', 'description', 'is_active']);
        $grade->update($validated);
        AuditLog::log('academic_grade_updated', $grade, $oldValues, $grade->only(array_keys($oldValues)));

        return back()->with('success', 'تم تحديث الصف الدراسي.');
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_grade_id' => ['required', 'exists:academic_grades,id'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
        ]);

        $section = AcademicSection::create($validated + ['is_active' => true]);
        AuditLog::log('academic_section_created', $section, null, $section->only(['academic_grade_id', 'name', 'academic_year']));

        return back()->with('success', 'تمت إضافة الشعبة الدراسية.');
    }

    public function updateSection(Request $request, AcademicSection $section): RedirectResponse
    {
        $validated = $request->validate([
            'academic_grade_id' => ['required', 'exists:academic_grades,id'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($validated['capacity'] < $section->enrollments()->where('status', 'active')->count()) {
            return back()->withErrors(['capacity' => 'لا يمكن خفض السعة عن عدد الطلاب ذوي القيود النشطة.']);
        }

        $oldValues = $section->only(array_keys($validated));
        $section->update($validated);
        AuditLog::log('academic_section_updated', $section, $oldValues, $validated);

        return back()->with('success', 'تم تحديث بيانات الشعبة.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_grade_id' => ['required', 'exists:academic_grades,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:academic_subjects,code'],
            'description' => ['nullable', 'string', 'max:2000'],
            'max_weekly_periods' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $subject = AcademicSubject::create($validated);
        AuditLog::log('academic_subject_created', $subject, null, $subject->only(['academic_grade_id', 'name', 'code']));

        return back()->with('success', 'تمت إضافة المادة الدراسية.');
    }

    public function updateSubject(Request $request, AcademicSubject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'academic_grade_id' => ['required', 'exists:academic_grades,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('academic_subjects', 'code')->ignore($subject->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'max_weekly_periods' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $oldValues = $subject->only(array_keys($validated));
        $subject->update($validated);
        AuditLog::log('academic_subject_updated', $subject, $oldValues, $validated);

        return back()->with('success', 'تم تحديث المادة الدراسية.');
    }

    public function assignSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_section_id' => ['required', 'exists:academic_sections,id'],
            'academic_subject_id' => ['required', 'exists:academic_subjects,id'],
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
        ]);

        $section = AcademicSection::findOrFail($validated['academic_section_id']);
        $subject = AcademicSubject::findOrFail($validated['academic_subject_id']);
        $teacher = HrEmployee::where('status', 'active')->findOrFail($validated['hr_employee_id']);

        if ($section->academic_grade_id !== $subject->academic_grade_id) {
            return back()->withErrors(['academic_subject_id' => 'يجب أن تكون المادة من الصف الدراسي نفسه.']);
        }

        $subject->teachers()->syncWithoutDetaching([$teacher->id]);
        $section->subjects()->syncWithoutDetaching([
            $subject->id => [
                'hr_employee_id' => $teacher->id,
                'academic_year' => $section->academic_year,
            ],
        ]);

        AuditLog::log('academic_subject_assigned', $subject, null, [
            'academic_section_id' => $section->id,
            'hr_employee_id' => $teacher->id,
            'academic_year' => $section->academic_year,
        ]);

        return back()->with('success', 'تم إسناد المادة للمعلم والشعبة.');
    }
}
