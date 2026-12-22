<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicExam;
use App\Models\AcademicGrade;
use App\Models\AcademicGradeScale;
use App\Models\AcademicSection;
use App\Models\AcademicSubject;
use App\Models\AuditLog;
use App\Models\HrEmployee;
use App\Models\StudentEnrollment;
use App\Models\StudentExamResult;
use App\Models\StudentTermResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminExamController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $examQuery = AcademicExam::query();
        $teacher = null;

        if ($user->isTeacher()) {
            $teacher = $user->employeeProfile;
            abort_unless($teacher, 403);
            $examQuery->where('hr_employee_id', $teacher->id);
        } elseif (! $user->isAdmin()) {
            abort(403);
        }

        $sectionsQuery = AcademicSection::query()
            ->where('is_active', true)
            ->with('grade');
        $subjectsQuery = AcademicSubject::query()
            ->with('grade')
            ->orderBy('name');

        if ($teacher) {
            $sectionsQuery->whereHas(
                'subjects',
                fn (Builder $query) => $query->where('academic_section_subject.hr_employee_id', $teacher->id)
            );
            $subjectsQuery->whereHas(
                'sections',
                fn (Builder $query) => $query->where('academic_section_subject.hr_employee_id', $teacher->id)
            );
        }

        $sections = $sectionsQuery->get();
        $gradesQuery = AcademicGrade::query()
            ->where('is_active', true)
            ->orderBy('level');

        if ($teacher) {
            $gradesQuery->whereIn('id', $sections->pluck('academic_grade_id'));
        }

        return view('dashboard.admin.exams.index', [
            'exams' => $examQuery
                ->with(['grade', 'section', 'subject', 'teacher', 'questions', 'results.enrollment.user'])
                ->with('section.enrollments.user')
                ->latest('exam_date')
                ->paginate(10),
            'grades' => $gradesQuery->get(),
            'sections' => $sections,
            'subjects' => $subjectsQuery->get(),
            'teachers' => $teacher
                ? collect([$teacher])
                : HrEmployee::query()->where('status', 'active')->orderBy('first_name')->get(),
            'teacherEmployeeId' => $teacher?->id,
            'gradeScales' => $user->isAdmin()
                ? AcademicGradeScale::query()->with('grade')->orderByDesc('min_score')->get()
                : collect(),
        ]);
    }

    public function mine(Request $request): View
    {
        $user = $request->user();
        $query = StudentExamResult::query()
            ->with(['exam.subject', 'exam.teacher', 'enrollment.user', 'enrollment.section'])
            ->where('is_published', true)
            ->whereHas('exam', fn (Builder $exams) => $exams->where('status', 'published'));

        if ($user->isStudent()) {
            $query->whereHas('enrollment', fn (Builder $enrollments) => $enrollments->where('user_id', $user->id));
        } elseif ($user->isGuardian()) {
            $childIds = $user->children()->pluck('users.id');
            $query->whereHas('enrollment', fn (Builder $enrollments) => $enrollments->whereIn('user_id', $childIds));
        } else {
            abort(403);
        }

        return view('dashboard.exams.mine', [
            'results' => $query->latest('graded_at')->paginate(30),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_grade_id' => ['required', 'exists:academic_grades,id'],
            'academic_section_id' => ['required', 'exists:academic_sections,id'],
            'academic_subject_id' => ['required', 'exists:academic_subjects,id'],
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'title' => ['required', 'string', 'max:255'],
            'exam_type' => ['required', Rule::in(['monthly', 'midterm', 'final', 'quiz', 'assignment'])],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'exam_date' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'semester' => ['required', 'string', 'max:100'],
        ]);

        if ($request->user()->isTeacher()) {
            abort_unless($request->user()->employeeProfile?->id === (int) $validated['hr_employee_id'], 403);
        } else {
            abort_unless($request->user()->isAdmin(), 403);
        }

        $section = AcademicSection::findOrFail($validated['academic_section_id']);
        $subject = AcademicSubject::findOrFail($validated['academic_subject_id']);
        $teacherAssigned = $section->subjects()
            ->whereKey($subject->id)
            ->wherePivot('hr_employee_id', $validated['hr_employee_id'])
            ->exists();

        if (
            $section->academic_grade_id !== (int) $validated['academic_grade_id']
            || $subject->academic_grade_id !== $section->academic_grade_id
            || ! $teacherAssigned
            || $section->academic_year !== $validated['academic_year']
        ) {
            return back()->withErrors([
                'academic_section_id' => 'يجب أن تتوافق بيانات الصف والشعبة والمادة والمعلم والسنة مع إسنادات الهيكل الأكاديمي.',
            ])->withInput();
        }

        $exam = AcademicExam::create($validated + [
            'status' => 'draft',
            'created_by' => $request->user()->getSchoolActorId(),
        ]);
        AuditLog::log('academic_exam_created', $exam, null, $exam->only(['title', 'academic_section_id', 'academic_subject_id', 'exam_date']));

        return back()->with('success', 'تم إنشاء الاختبار كمسودة.');
    }

    public function update(Request $request, AcademicExam $exam): RedirectResponse
    {
        abort_unless($exam->status === 'draft', 404);
        $this->authorizeExamManagement($request, $exam);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'exam_type' => ['required', Rule::in(['monthly', 'midterm', 'final', 'quiz', 'assignment'])],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'exam_date' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        if ($exam->questions()->sum('score') > (float) $validated['max_score']) {
            return back()->withErrors([
                'max_score' => 'لا يمكن أن تقل الدرجة النهائية عن مجموع درجات الأسئلة.',
            ])->withInput();
        }

        if ($exam->results()->where('score_obtained', '>', $validated['max_score'])->exists()) {
            return back()->withErrors([
                'max_score' => 'لا يمكن أن تقل الدرجة النهائية عن درجة طالب مسجلة.',
            ])->withInput();
        }

        $exam->update($validated);
        AuditLog::log('academic_exam_updated', $exam, null, $exam->only([
            'title', 'exam_type', 'max_score', 'exam_date', 'duration_minutes',
        ]));

        return back()->with('success', 'تم تحديث الاختبار.');
    }

    public function destroy(Request $request, AcademicExam $exam): RedirectResponse
    {
        abort_unless($exam->status === 'draft', 404);
        $this->authorizeExamManagement($request, $exam);

        if ($exam->results()->exists()) {
            return back()->withErrors([
                'exam' => 'لا يمكن حذف مسودة رُصدت لها درجات.',
            ]);
        }

        AuditLog::log('academic_exam_deleted', $exam, null, $exam->only(['title', 'hr_employee_id']));
        $exam->delete();

        return back()->with('success', 'تم حذف الاختبار المسودة.');
    }

    public function storeQuestion(Request $request, AcademicExam $exam): RedirectResponse
    {
        abort_unless($exam->status === 'draft', 404);
        $this->authorizeExamManagement($request, $exam);

        $validated = $request->validate([
            'question_text' => ['required', 'string', 'max:10000'],
            'question_type' => ['required', Rule::in(['mcq', 'true_false', 'essay', 'short_answer'])],
            'options' => ['nullable', 'array', 'min:2', 'max:10'],
            'options.*' => ['required', 'string', 'max:500'],
            'correct_answer' => ['nullable', 'string', 'max:2000'],
            'score' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ]);

        $currentQuestionScore = (float) $exam->questions()->sum('score');
        if ($currentQuestionScore + (float) $validated['score'] > (float) $exam->max_score) {
            return back()->withErrors(['score' => 'مجموع درجات الأسئلة سيتجاوز الدرجة النهائية للاختبار.'])->withInput();
        }

        if ($validated['question_type'] === 'mcq' && empty($validated['options'])) {
            return back()->withErrors(['options' => 'أدخل خيارات سؤال الاختيار من متعدد.'])->withInput();
        }

        $question = $exam->questions()->create([
            ...$validated,
            'options' => $validated['options'] ?? null,
        ]);
        AuditLog::log('academic_exam_question_created', $question, null, $question->only([
            'academic_exam_id', 'question_type', 'score',
        ]));

        return back()->with('success', 'تمت إضافة السؤال.');
    }

    public function storeResults(Request $request, AcademicExam $exam): RedirectResponse
    {
        abort_unless($exam->status !== 'archived', 404);
        $this->authorizeExamManagement($request, $exam);

        $validated = $request->validate([
            'results' => ['required', 'array', 'min:1'],
            'results.*.score_obtained' => ['required', 'numeric', 'min:0'],
            'results.*.remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($validated['results'] as $record) {
            if ((float) $record['score_obtained'] > (float) $exam->max_score) {
                throw ValidationException::withMessages([
                    'results' => 'لا يمكن أن تتجاوز درجة الطالب الدرجة النهائية للاختبار.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $exam, $request): void {
            $enrollments = StudentEnrollment::query()
                ->where('academic_section_id', $exam->academic_section_id)
                ->where('academic_year', $exam->academic_year)
                ->where('status', 'active')
                ->whereIn('id', array_keys($validated['results']))
                ->get()
                ->keyBy('id');

            if ($enrollments->count() !== count($validated['results'])) {
                throw ValidationException::withMessages([
                    'results' => 'تتضمن النتائج طالباً غير مقيد في شعبة الاختبار وسنته الدراسية.',
                ]);
            }

            foreach ($validated['results'] as $enrollmentId => $record) {
                $gradeScale = AcademicGradeScale::query()
                    ->where(function ($query) use ($exam): void {
                        $query->whereNull('academic_grade_id')
                            ->orWhere('academic_grade_id', $exam->academic_grade_id);
                    })
                    ->where('min_score', '<=', ((float) $record['score_obtained'] / (float) $exam->max_score) * 100)
                    ->where('max_score', '>=', ((float) $record['score_obtained'] / (float) $exam->max_score) * 100)
                    ->orderByRaw('CASE WHEN academic_grade_id IS NULL THEN 1 ELSE 0 END')
                    ->first();

                StudentExamResult::updateOrCreate(
                    ['academic_exam_id' => $exam->id, 'student_enrollment_id' => $enrollmentId],
                    [
                        'score_obtained' => $record['score_obtained'],
                        'grade_letter' => $gradeScale?->grade_letter,
                        'remarks' => $record['remarks'] ?? null,
                        'graded_by' => $request->user()->getSchoolActorId(),
                        'graded_at' => now(),
                        'is_published' => $exam->status === 'published',
                    ]
                );
            }

            AuditLog::log('academic_exam_results_recorded', $exam, null, [
                'records_count' => count($validated['results']),
            ]);
        });

        return back()->with('success', 'تم حفظ درجات الطلاب.');
    }

    public function publish(AcademicExam $exam): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        if ($exam->status === 'archived') {
            return back()->withErrors(['exam' => 'لا يمكن نشر اختبار مؤرشف.']);
        }

        DB::transaction(function () use ($exam): void {
            $lockedExam = AcademicExam::query()->lockForUpdate()->findOrFail($exam->id);
            $lockedExam->update(['status' => 'published']);
            $lockedExam->results()->whereNotNull('graded_at')->update(['is_published' => true]);
            AuditLog::log('academic_exam_published', $lockedExam);
        });

        return back()->with('success', 'تم نشر الاختبار والدرجات المرصودة.');
    }

    public function storeGradeScale(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $validated = $request->validate([
            'academic_grade_id' => ['nullable', 'exists:academic_grades,id'],
            'min_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_score' => ['required', 'numeric', 'min:0', 'max:100', 'gt:min_score'],
            'grade_letter' => ['required', 'string', 'max:5'],
            'gpa_points' => ['required', 'numeric', 'min:0', 'max:5'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $scale = AcademicGradeScale::create($validated);
        AuditLog::log('academic_grade_scale_created', $scale, null, $scale->only([
            'academic_grade_id', 'min_score', 'max_score', 'grade_letter', 'gpa_points',
        ]));

        return back()->with('success', 'تمت إضافة مستوى سلم الدرجات.');
    }

    public function computeTermResults(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $validated = $request->validate([
            'academic_section_id' => ['required', 'exists:academic_sections,id'],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'semester' => ['required', 'string', 'max:100'],
        ]);

        $section = AcademicSection::findOrFail($validated['academic_section_id']);
        $enrollments = StudentEnrollment::query()
            ->where('academic_section_id', $section->id)
            ->where('academic_year', $validated['academic_year'])
            ->where('status', 'active')
            ->with(['examResults' => function ($query) use ($validated): void {
                $query->where('is_published', true)
                    ->with('exam')
                    ->whereHas('exam', fn ($examQuery) => $examQuery
                        ->where('semester', $validated['semester'])
                        ->where('academic_year', $validated['academic_year']));
            }])
            ->get()
            ->map(function (StudentEnrollment $enrollment) use ($section): array {
                $results = $enrollment->examResults;
                $sum = (float) $results->sum('score_obtained');
                $average = $results->count() > 0
                    ? $results->avg(fn ($result): float => ((float) $result->score_obtained / (float) $result->exam->max_score) * 100)
                    : 0.0;
                $scale = AcademicGradeScale::query()
                    ->where(fn ($query) => $query->whereNull('academic_grade_id')->orWhere('academic_grade_id', $section->academic_grade_id))
                    ->where('min_score', '<=', $average)
                    ->where('max_score', '>=', $average)
                    ->orderByRaw('CASE WHEN academic_grade_id IS NULL THEN 1 ELSE 0 END')
                    ->first();

                return [
                    'enrollment' => $enrollment,
                    'total_score' => $sum,
                    'average' => $average,
                    'gpa' => (float) ($scale?->gpa_points ?? 0),
                    'status' => $average >= 60 ? 'passed' : 'failed',
                ];
            })
            ->sortByDesc('average')
            ->values();

        DB::transaction(function () use ($enrollments, $section, $validated): void {
            foreach ($enrollments as $index => $result) {
                StudentTermResult::updateOrCreate(
                    [
                        'student_enrollment_id' => $result['enrollment']->id,
                        'academic_year' => $validated['academic_year'],
                        'semester' => $validated['semester'],
                    ],
                    [
                        'total_score' => $result['total_score'],
                        'average' => $result['average'],
                        'gpa' => $result['gpa'],
                        'rank_in_section' => $index + 1,
                        'status' => $result['status'],
                        'computed_at' => now(),
                    ]
                );
            }

            AuditLog::log('student_term_results_computed', $section, null, [
                'academic_year' => $validated['academic_year'],
                'semester' => $validated['semester'],
                'students_count' => $enrollments->count(),
            ]);
        });

        return back()->with('success', 'تم احتساب المعدلات والترتيب الفصلي للطلاب.');
    }

    private function authorizeExamManagement(Request $request, AcademicExam $exam): void
    {
        if ($request->user()->isAdmin()) {
            return;
        }

        abort_unless(
            $request->user()->isTeacher()
                && $request->user()->employeeProfile?->id === $exam->hr_employee_id,
            403
        );
    }
}
