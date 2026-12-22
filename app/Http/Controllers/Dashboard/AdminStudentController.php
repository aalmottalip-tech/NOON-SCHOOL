<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicSection;
use App\Models\AuditLog;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminStudentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $students = User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', 'Student')->where('roles.guard_name', 'web'))
            ->with(['activeEnrollment.section.grade'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.admin.students.index', compact('students', 'search'));
    }

    public function create(): View
    {
        return view('dashboard.admin.students.form', [
            'student' => null,
            'enrollment' => null,
            'sections' => $this->availableSections(),
            'guardians' => $this->guardians(),
            'selectedGuardianIds' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $newGuardianInput = $request->input('new_guardian', []);
        $hasNewGuardian = is_array($newGuardianInput)
            && collect($newGuardianInput)->contains(fn (mixed $value): bool => filled($value));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'section_id' => ['required', Rule::exists('academic_sections', 'id')->where('is_active', true)],
            'enrollment_date' => ['required', 'date'],
            'guardian_ids' => ['sometimes', 'array'],
            'guardian_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
            'new_guardian' => ['sometimes', 'array:name,email,phone,password,password_confirmation'],
            'new_guardian.name' => [Rule::requiredIf($hasNewGuardian), 'nullable', 'string', 'max:255'],
            'new_guardian.email' => [Rule::requiredIf($hasNewGuardian), 'nullable', 'email', 'max:255', 'unique:users,email'],
            'new_guardian.phone' => ['nullable', 'string', 'max:30'],
            'new_guardian.password' => [Rule::requiredIf($hasNewGuardian), 'nullable', 'string', 'min:8', 'confirmed'],
            'new_guardian.password_confirmation' => [Rule::requiredIf($hasNewGuardian), 'nullable', 'string'],
        ]);
        $this->ensureActiveGuardians($validated['guardian_ids'] ?? []);

        DB::transaction(function () use ($validated): void {
            $section = AcademicSection::query()
                ->whereKey($validated['section_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureAvailableSeat($section);

            $student = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => 'student',
                'status' => 'active',
                'password' => $validated['password'],
            ]);
            $student->assignRole('Student');

            $guardianIds = $validated['guardian_ids'] ?? [];

            if (filled($validated['new_guardian']['name'] ?? null)) {
                $guardian = User::create([
                    'name' => $validated['new_guardian']['name'],
                    'email' => $validated['new_guardian']['email'],
                    'phone' => $validated['new_guardian']['phone'] ?? null,
                    'role' => 'guardian',
                    'status' => 'active',
                    'password' => $validated['new_guardian']['password'],
                ]);
                $guardian->assignRole('Guardian');
                $guardianIds[] = $guardian->id;

                AuditLog::log('guardian_created', $guardian, null, [
                    'name' => $guardian->name,
                    'email' => $guardian->email,
                    'phone' => $guardian->phone,
                ]);
            }

            $enrollment = $student->studentEnrollments()->create([
                'academic_section_id' => $section->id,
                'academic_year' => $section->academic_year,
                'enrollment_date' => $validated['enrollment_date'],
                'status' => 'active',
            ]);
            $this->syncSectionEnrollmentCount($section);
            $student->guardians()->sync($guardianIds);

            AuditLog::log('student_enrolled', $enrollment, null, [
                'student_id' => $student->id,
                'academic_section_id' => $section->id,
                'academic_year' => $section->academic_year,
            ]);
        });

        return redirect()
            ->route('dashboard.admin.students.index')
            ->with('success', 'تم تسجيل الطالب وإضافته إلى الشعبة بنجاح.');
    }

    public function edit(User $student): View
    {
        $this->ensureStudent($student);
        $student->load(['activeEnrollment.section', 'guardians']);
        $enrollment = $student->activeEnrollment;

        return view('dashboard.admin.students.form', [
            'student' => $student,
            'enrollment' => $enrollment,
            'sections' => $this->availableSections($enrollment),
            'guardians' => $this->guardians(),
            'selectedGuardianIds' => $student->guardians->modelKeys(),
        ]);
    }

    public function update(Request $request, User $student): RedirectResponse
    {
        $this->ensureStudent($student);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'section_id' => ['required', Rule::exists('academic_sections', 'id')->where('is_active', true)],
            'enrollment_date' => ['required', 'date'],
            'guardian_ids' => ['sometimes', 'array'],
            'guardian_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
        ]);
        $this->ensureActiveGuardians($validated['guardian_ids'] ?? []);

        DB::transaction(function () use ($student, $validated): void {
            $enrollment = $student->studentEnrollments()
                ->where('status', 'active')
                ->latest()
                ->first();
            $sectionIds = collect([$validated['section_id'], $enrollment?->academic_section_id])
                ->filter()
                ->unique()
                ->sort()
                ->values();
            $sections = AcademicSection::query()
                ->whereIn('id', $sectionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $section = $sections->get((int) $validated['section_id']);

            abort_if(! $section, 404);

            $currentSection = $enrollment
                ? $sections->get($enrollment->academic_section_id)
                : null;

            abort_if($enrollment && ! $currentSection, 404);

            if ($enrollment && $enrollment->academic_year !== $section->academic_year) {
                throw ValidationException::withMessages([
                    'section_id' => 'لا يمكن تغيير السنة الدراسية من شاشة تعديل بيانات الطالب.',
                ]);
            }

            $this->ensureAvailableSeat($section, $enrollment);

            $oldValues = [
                'name' => $student->name,
                'email' => $student->email,
                'phone' => $student->phone,
                'academic_section_id' => $enrollment?->academic_section_id,
            ];

            $student->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ]);

            if (! empty($validated['password'])) {
                $student->password = $validated['password'];
            }

            $student->save();

            if ($enrollment) {
                $enrollment->update([
                    'academic_section_id' => $section->id,
                    'enrollment_date' => $validated['enrollment_date'],
                ]);
            } else {
                $enrollment = $student->studentEnrollments()->create([
                    'academic_section_id' => $section->id,
                    'academic_year' => $section->academic_year,
                    'enrollment_date' => $validated['enrollment_date'],
                    'status' => 'active',
                ]);
            }

            $this->syncSectionEnrollmentCount($section);

            if ($currentSection && $currentSection->id !== $section->id) {
                $this->syncSectionEnrollmentCount($currentSection);
            }

            $student->guardians()->sync($validated['guardian_ids'] ?? []);

            AuditLog::log('student_updated', $student, $oldValues, [
                'name' => $student->name,
                'email' => $student->email,
                'phone' => $student->phone,
                'academic_section_id' => $section->id,
            ]);
        });

        return redirect()
            ->route('dashboard.admin.students.index')
            ->with('success', 'تم تحديث بيانات الطالب والقيد الدراسي بنجاح.');
    }

    /**
     * @return Collection<int, AcademicSection>
     */
    private function availableSections(?StudentEnrollment $enrollment = null): Collection
    {
        return AcademicSection::query()
            ->with('grade')
            ->withCount([
                'enrollments as active_enrollments_count' => fn (Builder $query) => $query
                    ->where('status', 'active')
                    ->whereColumn('student_enrollments.academic_year', 'academic_sections.academic_year'),
            ])
            ->where('is_active', true)
            ->when($enrollment, fn (Builder $query) => $query->where('academic_year', $enrollment->academic_year))
            ->orderBy('academic_grade_id')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function guardians(): Collection
    {
        return User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', 'Guardian')->where('roles.guard_name', 'web'))
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function ensureAvailableSeat(AcademicSection $section, ?StudentEnrollment $currentEnrollment = null): void
    {
        $activeEnrollmentCount = $section->enrollments()
            ->where('academic_year', $section->academic_year)
            ->where('status', 'active')
            ->when($currentEnrollment, fn (Builder $query) => $query->whereKeyNot($currentEnrollment->id))
            ->count();

        if ($activeEnrollmentCount >= $section->capacity) {
            throw ValidationException::withMessages([
                'section_id' => 'اكتمل العدد المسموح به في هذه الشعبة.',
            ]);
        }
    }

    private function syncSectionEnrollmentCount(AcademicSection $section): void
    {
        $section->update([
            'current_enrollment' => $section->enrollments()
                ->where('academic_year', $section->academic_year)
                ->where('status', 'active')
                ->count(),
        ]);
    }

    private function ensureStudent(User $student): void
    {
        abort_unless($student->isStudent(), 404);
    }

    /**
     * @param  list<int>  $guardianIds
     */
    private function ensureActiveGuardians(array $guardianIds): void
    {
        if ($guardianIds === []) {
            return;
        }

        $matchingGuardians = User::query()
            ->whereIn('id', $guardianIds)
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', 'Guardian')->where('roles.guard_name', 'web'))
            ->count();

        if ($matchingGuardians !== count($guardianIds)) {
            throw ValidationException::withMessages([
                'guardian_ids' => 'يجب اختيار حسابات أولياء أمور نشطة فقط.',
            ]);
        }
    }
}
