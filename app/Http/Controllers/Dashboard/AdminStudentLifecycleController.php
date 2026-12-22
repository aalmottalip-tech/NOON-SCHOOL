<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicSection;
use App\Models\AuditLog;
use App\Models\StudentEnrollment;
use App\Models\StudentPromotion;
use App\Models\StudentStatusHistory;
use App\Models\StudentTransferRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminStudentLifecycleController extends Controller
{
    public function index(): View
    {
        return view('dashboard.admin.lifecycle.index', [
            'promotions' => StudentPromotion::query()
                ->with(['enrollment.user', 'fromSection.grade', 'toSection.grade', 'approver'])
                ->latest()
                ->paginate(15, ['*'], 'promotions_page'),
            'transfers' => StudentTransferRequest::query()
                ->with(['enrollment.user', 'reviewer'])
                ->latest()
                ->paginate(15, ['*'], 'transfers_page'),
            'enrollments' => StudentEnrollment::query()
                ->with(['user', 'section.grade'])
                ->where('status', 'active')
                ->latest()
                ->get(),
            'sections' => AcademicSection::query()
                ->with('grade')
                ->withCount(['enrollments as active_enrollments_count' => fn ($query) => $query->where('status', 'active')])
                ->where('is_active', true)
                ->orderBy('academic_grade_id')
                ->get(),
        ]);
    }

    public function storePromotion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_enrollment_id' => ['required', 'exists:student_enrollments,id'],
            'promotion_type' => ['required', Rule::in(['promotion', 'repetition', 'transfer_internal', 'transfer_external', 'withdrawal'])],
            'to_academic_section_id' => ['nullable', 'exists:academic_sections,id'],
            'to_academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'effective_date' => ['required', 'date'],
        ]);

        $enrollment = StudentEnrollment::with('section')->findOrFail($validated['student_enrollment_id']);
        if ($enrollment->status !== 'active') {
            return back()->withErrors(['student_enrollment_id' => 'لا يمكن إنشاء إجراء لطالب ليس لديه قيد نشط.'])->withInput();
        }

        $toSection = ! empty($validated['to_academic_section_id'])
            ? AcademicSection::findOrFail($validated['to_academic_section_id'])
            : null;

        if (in_array($validated['promotion_type'], ['promotion', 'repetition', 'transfer_internal'], true) && ! $toSection) {
            return back()->withErrors(['to_academic_section_id' => 'حدد الشعبة المستهدفة لهذا الإجراء.'])->withInput();
        }

        if ($toSection && $toSection->academic_year !== $validated['to_academic_year']) {
            return back()->withErrors(['to_academic_year' => 'السنة الدراسية لا تطابق سنة الشعبة المستهدفة.'])->withInput();
        }

        if (in_array($validated['promotion_type'], ['promotion', 'repetition'], true)
            && $validated['to_academic_year'] === $enrollment->academic_year) {
            return back()->withErrors(['to_academic_year' => 'يجب أن تكون السنة الدراسية المستهدفة مختلفة عن سنة القيد الحالي.'])->withInput();
        }

        if ($validated['promotion_type'] === 'repetition' && $toSection?->academic_grade_id !== $enrollment->section->academic_grade_id) {
            return back()->withErrors(['to_academic_section_id' => 'يجب أن تكون شعبة الإعادة من الصف الدراسي نفسه.'])->withInput();
        }

        if ($validated['promotion_type'] === 'promotion' && $toSection?->academic_grade_id <= $enrollment->section->academic_grade_id) {
            return back()->withErrors(['to_academic_section_id' => 'يجب أن يكون الصف المستهدف أعلى من الصف الحالي للترقية.'])->withInput();
        }

        if ($validated['promotion_type'] === 'transfer_internal'
            && ($toSection?->academic_grade_id !== $enrollment->section->academic_grade_id
                || $validated['to_academic_year'] !== $enrollment->academic_year)) {
            return back()->withErrors(['to_academic_section_id' => 'يجب أن يكون النقل الداخلي إلى شعبة أخرى في الصف والسنة نفسيهما.'])->withInput();
        }

        if (in_array($validated['promotion_type'], ['transfer_external', 'withdrawal'], true) && $toSection) {
            return back()->withErrors(['to_academic_section_id' => 'لا تحدد شعبة مستهدفة للنقل الخارجي أو الانسحاب.'])->withInput();
        }

        $promotion = StudentPromotion::create([
            'student_enrollment_id' => $enrollment->id,
            'from_academic_section_id' => $enrollment->academic_section_id,
            'to_academic_section_id' => $toSection?->id,
            'from_academic_year' => $enrollment->academic_year,
            'to_academic_year' => $validated['to_academic_year'],
            'promotion_type' => $validated['promotion_type'],
            'reason' => $validated['reason'] ?? null,
            'effective_date' => $validated['effective_date'],
            'status' => 'pending',
        ]);

        AuditLog::log('student_lifecycle_created', $promotion, null, $promotion->only([
            'student_enrollment_id', 'promotion_type', 'from_academic_year', 'to_academic_year',
        ]));

        return back()->with('success', 'تم إنشاء معاملة الترقية أو النقل للمراجعة.');
    }

    public function reviewPromotion(Request $request, StudentPromotion $promotion): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        DB::transaction(function () use ($request, $promotion, $validated): void {
            $lockedPromotion = StudentPromotion::query()->lockForUpdate()->findOrFail($promotion->id);
            if ($lockedPromotion->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'تمت مراجعة هذه المعاملة مسبقاً.']);
            }

            if ($validated['status'] === 'rejected') {
                $lockedPromotion->update([
                    'status' => 'rejected',
                    'approved_by' => $request->user()->getSchoolActorId(),
                    'approved_at' => now(),
                ]);
                AuditLog::log('student_lifecycle_rejected', $lockedPromotion);

                return;
            }

            $enrollment = StudentEnrollment::query()->lockForUpdate()->findOrFail($lockedPromotion->student_enrollment_id);
            if ($enrollment->status !== 'active') {
                throw ValidationException::withMessages(['status' => 'لم يعد القيد الدراسي نشطاً.']);
            }

            $source = AcademicSection::query()->lockForUpdate()->findOrFail($lockedPromotion->from_academic_section_id);
            $target = $lockedPromotion->to_academic_section_id
                ? AcademicSection::query()->lockForUpdate()->findOrFail($lockedPromotion->to_academic_section_id)
                : null;
            $type = $lockedPromotion->promotion_type;

            if (in_array($type, ['promotion', 'repetition'], true)) {
                if (! $target || $target->academic_year !== $lockedPromotion->to_academic_year) {
                    throw ValidationException::withMessages(['status' => 'الشعبة والسنة الدراسية المستهدفتان غير متطابقتين.']);
                }
                if (StudentEnrollment::where('user_id', $enrollment->user_id)
                    ->where('academic_year', $lockedPromotion->to_academic_year)
                    ->exists()) {
                    throw ValidationException::withMessages(['status' => 'يوجد قيد سابق لهذا الطالب في السنة المستهدفة.']);
                }

                $this->ensureAvailableSeat($target);
                $enrollment->update(['status' => 'graduated']);
                $newEnrollment = StudentEnrollment::create([
                    'user_id' => $enrollment->user_id,
                    'academic_section_id' => $target->id,
                    'academic_year' => $lockedPromotion->to_academic_year,
                    'enrollment_date' => $lockedPromotion->effective_date,
                    'status' => 'active',
                ]);
                StudentStatusHistory::create([
                    'student_enrollment_id' => $enrollment->id,
                    'status' => 'graduated',
                    'changed_by' => $request->user()->getSchoolActorId(),
                    'changed_at' => now(),
                    'notes' => 'إجراء '.$type.' إلى السنة '.$lockedPromotion->to_academic_year,
                ]);
                StudentStatusHistory::create([
                    'student_enrollment_id' => $newEnrollment->id,
                    'status' => 'active',
                    'changed_by' => $request->user()->getSchoolActorId(),
                    'changed_at' => now(),
                    'notes' => 'قيد جديد بعد إجراء '.$type,
                ]);
                $this->syncSectionEnrollmentCount($source);
                $this->syncSectionEnrollmentCount($target);
            } elseif ($type === 'transfer_internal') {
                if (! $target || $target->academic_year !== $enrollment->academic_year) {
                    throw ValidationException::withMessages(['status' => 'يجب أن تكون الشعبة المستهدفة ضمن سنة القيد الحالية.']);
                }

                $this->ensureAvailableSeat($target, $enrollment);
                $enrollment->update(['academic_section_id' => $target->id]);
                $this->syncSectionEnrollmentCount($source);
                $this->syncSectionEnrollmentCount($target);
                StudentStatusHistory::create([
                    'student_enrollment_id' => $enrollment->id,
                    'status' => 'transferred',
                    'changed_by' => $request->user()->getSchoolActorId(),
                    'changed_at' => now(),
                    'notes' => 'نقل داخلي إلى '.$target->name,
                ]);
            } else {
                $newStatus = $type === 'withdrawal' ? 'withdrawn' : 'transferred';
                $enrollment->update(['status' => $newStatus]);
                $this->syncSectionEnrollmentCount($source);
                StudentStatusHistory::create([
                    'student_enrollment_id' => $enrollment->id,
                    'status' => $newStatus,
                    'changed_by' => $request->user()->getSchoolActorId(),
                    'changed_at' => now(),
                    'notes' => $lockedPromotion->reason,
                ]);
            }

            $lockedPromotion->update([
                'status' => 'approved',
                'approved_by' => $request->user()->getSchoolActorId(),
                'approved_at' => now(),
            ]);
            AuditLog::log('student_lifecycle_approved', $lockedPromotion);
        });

        return back()->with('success', 'تم اعتماد المعاملة وتحديث القيد الدراسي.');
    }

    public function reviewTransfer(Request $request, StudentTransferRequest $transfer): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $transfer, $validated): void {
            $lockedTransfer = StudentTransferRequest::query()->lockForUpdate()->findOrFail($transfer->id);
            if ($lockedTransfer->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'تمت مراجعة هذا الطلب مسبقاً.']);
            }

            if ($validated['status'] === 'approved' && $lockedTransfer->direction === 'out') {
                $enrollment = StudentEnrollment::query()->lockForUpdate()->findOrFail($lockedTransfer->student_enrollment_id);
                if ($enrollment->status !== 'active') {
                    throw ValidationException::withMessages(['status' => 'لم يعد قيد الطالب نشطاً.']);
                }

                $enrollment->update(['status' => 'transferred']);
                $section = AcademicSection::query()->lockForUpdate()->findOrFail($enrollment->academic_section_id);
                $this->syncSectionEnrollmentCount($section);
                StudentStatusHistory::create([
                    'student_enrollment_id' => $enrollment->id,
                    'status' => 'transferred',
                    'changed_by' => $request->user()->getSchoolActorId(),
                    'changed_at' => now(),
                    'notes' => $validated['review_notes'] ?? 'تم اعتماد طلب النقل الخارجي.',
                ]);
            }

            $lockedTransfer->update([
                ...$validated,
                'reviewed_by' => $request->user()->getSchoolActorId(),
            ]);
            AuditLog::log('student_transfer_'.$validated['status'], $lockedTransfer);
        });

        return back()->with('success', 'تم تحديث حالة طلب النقل.');
    }

    public function storeTransferRequest(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isStudent() || $request->user()->isGuardian(), 403);

        $validated = $request->validate([
            'student_enrollment_id' => ['required', 'exists:student_enrollments,id'],
            'direction' => ['required', Rule::in(['out'])],
            'school_name' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $enrollment = StudentEnrollment::query()
            ->where('status', 'active')
            ->findOrFail($validated['student_enrollment_id']);
        $isOwnEnrollment = $request->user()->isStudent() && $enrollment->user_id === $request->user()->id;
        $isWardEnrollment = $request->user()->isGuardian()
            && $request->user()->children()->whereKey($enrollment->user_id)->exists();
        abort_unless($isOwnEnrollment || $isWardEnrollment, 403);

        $transfer = StudentTransferRequest::create($validated + ['status' => 'pending']);
        AuditLog::log('student_transfer_requested', $transfer);

        return back()->with('success', 'تم إرسال طلب النقل إلى إدارة المدرسة.');
    }

    private function ensureAvailableSeat(AcademicSection $section, ?StudentEnrollment $currentEnrollment = null): void
    {
        $activeCount = $section->enrollments()
            ->where('academic_year', $section->academic_year)
            ->where('status', 'active')
            ->when($currentEnrollment, fn ($query) => $query->where('id', '!=', $currentEnrollment->id))
            ->count();

        if ($activeCount >= $section->capacity) {
            throw ValidationException::withMessages(['to_academic_section_id' => 'اكتملت سعة الشعبة المستهدفة.']);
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
}
