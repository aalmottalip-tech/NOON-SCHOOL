<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FeeInvoice;
use App\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminFinanceController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard.admin.finance.index', [
            'invoices' => FeeInvoice::query()
                ->with(['enrollment.user', 'enrollment.section.grade', 'guardian', 'payments'])
                ->latest()
                ->paginate(20),
            'enrollments' => StudentEnrollment::query()
                ->with(['user.guardians', 'section.grade'])
                ->where('status', 'active')
                ->latest()
                ->get(),
            'totalCollected' => $request->user()->can('finance.reports.view')
                ? FeeInvoice::sum('paid_amount')
                : 0,
            'totalDue' => $request->user()->can('finance.reports.view')
                ? FeeInvoice::whereIn('status', ['unpaid', 'partial'])
                    ->selectRaw('SUM(total_amount - paid_amount) as amount')
                    ->value('amount') ?? 0
                : 0,
        ]);
    }

    public function storeInvoice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_enrollment_id' => ['required', 'exists:student_enrollments,id'],
            'guardian_id' => ['nullable', 'exists:users,id'],
            'invoice_number' => ['required', 'string', 'max:100', 'unique:fee_invoices,invoice_number'],
            'total_amount' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'due_date' => ['required', 'date'],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'semester' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $enrollment = StudentEnrollment::with('user.guardians')->findOrFail($validated['student_enrollment_id']);
        if (
            $validated['guardian_id'] &&
            ! $enrollment->user->guardians->contains('id', (int) $validated['guardian_id'])
        ) {
            return back()->withErrors(['guardian_id' => 'ولي الأمر المحدد غير مرتبط بالطالب.'])->withInput();
        }

        $invoice = FeeInvoice::create([
            ...$validated,
            'status' => 'unpaid',
            'paid_amount' => 0,
            'created_by' => $request->user()->getSchoolActorId(),
        ]);

        AuditLog::log('fee_invoice_created', $invoice, null, $invoice->only([
            'student_enrollment_id', 'guardian_id', 'invoice_number', 'total_amount', 'due_date',
        ]));

        return back()->with('success', 'تم إصدار الفاتورة.');
    }

    public function storePayment(Request $request, FeeInvoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'amount_paid' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'card', 'online'])],
            'reference_number' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $invoice, $request): void {
            $lockedInvoice = FeeInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $amount = (float) $validated['amount_paid'];
            $remaining = (float) $lockedInvoice->total_amount - (float) $lockedInvoice->paid_amount;

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'قيمة السداد تتجاوز الرصيد المتبقي على الفاتورة.',
                ]);
            }

            $payment = $lockedInvoice->payments()->create([
                ...$validated,
                'received_by' => $request->user()->getSchoolActorId(),
            ]);

            $newPaidAmount = (float) $lockedInvoice->paid_amount + $amount;
            $lockedInvoice->update([
                'paid_amount' => $newPaidAmount,
                'status' => $newPaidAmount >= (float) $lockedInvoice->total_amount ? 'paid' : 'partial',
            ]);

            AuditLog::log('fee_payment_received', $payment, null, [
                'fee_invoice_id' => $lockedInvoice->id,
                'amount_paid' => $amount,
                'payment_method' => $validated['payment_method'],
            ]);
        });

        return back()->with('success', 'تم تسجيل سند القبض وتحديث رصيد الفاتورة.');
    }
}
