<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\HrBonus;
use App\Models\HrDeducation;
use App\Models\HrDepartment;
use App\Models\HrEmployee;
use App\Models\HrPayroll;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminHrController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard.admin.hr.index', [
            'employees' => HrEmployee::query()->with(['department', 'user'])->orderBy('first_name')->get(),
            'departments' => HrDepartment::query()->where('is_active', true)->orderBy('name')->get(),
            'availableUsers' => User::query()->where(function (Builder $query): void {
                $query->whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', 'Teacher')->where('roles.guard_name', 'web'))
                    ->orWhere('role', 'legacy_admin');
            })->orderBy('name')->get(),
            'payrolls' => $request->user()->can('hr.payroll.view')
                ? HrPayroll::query()->with('employee')->latest('year')->latest('month')->paginate(20)
                : collect(),
        ]);
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id', 'unique:hr_employees,user_id'],
            'employee_number' => ['required', 'string', 'max:50', 'unique:hr_employees,employee_number'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'department_id' => ['nullable', 'exists:hr_departments,id'],
            'hire_date' => ['required', 'date'],
            'base_salary' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'on_leave', 'terminated', 'suspended'])],
        ]);

        if ($validated['user_id'] && ! $this->isLinkableStaff((int) $validated['user_id'])) {
            return back()->withErrors(['user_id' => 'يمكن ربط ملف الموظف بحساب معلم أو مدير فقط.'])->withInput();
        }

        $employee = HrEmployee::create($validated);
        AuditLog::log('hr_employee_created', $employee, null, $employee->only(['employee_number', 'first_name', 'last_name', 'position']));

        return back()->with('success', 'تمت إضافة ملف الموظف.');
    }

    public function updateEmployee(Request $request, HrEmployee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('hr_employees', 'user_id')->ignore($employee->id)],
            'employee_number' => ['required', 'string', 'max:50', Rule::unique('hr_employees', 'employee_number')->ignore($employee->id)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'department_id' => ['nullable', 'exists:hr_departments,id'],
            'hire_date' => ['required', 'date'],
            'base_salary' => [
                $request->user()->can('hr.payroll.manage') ? 'required' : 'prohibited',
                'numeric',
                'min:0',
                'max:10000000',
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'on_leave', 'terminated', 'suspended'])],
        ]);

        if ($validated['user_id'] && ! $this->isLinkableStaff((int) $validated['user_id'])) {
            return back()->withErrors(['user_id' => 'يمكن ربط ملف الموظف بحساب معلم أو مدير فقط.'])->withInput();
        }

        $oldValues = $employee->only(array_keys($validated));
        $employee->update($validated);
        AuditLog::log('hr_employee_updated', $employee, $oldValues, $validated);

        return back()->with('success', 'تم تحديث بيانات الموظف.');
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:hr_departments,code'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $department = HrDepartment::create($validated + ['is_active' => true]);
        AuditLog::log('hr_department_created', $department);

        return back()->with('success', 'تمت إضافة القسم الإداري.');
    }

    public function storeAdjustment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'type' => ['required', Rule::in(['bonus', 'deduction'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'reason' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date'],
        ]);

        $employee = HrEmployee::findOrFail($validated['hr_employee_id']);
        $date = Carbon::parse($validated['date']);
        $existingPayroll = $employee->payrolls()
            ->where('year', $date->year)
            ->where('month', $date->month)
            ->whereIn('status', ['approved', 'paid'])
            ->exists();

        if ($existingPayroll) {
            return back()->withErrors(['date' => 'لا يمكن إضافة مكافأة أو خصم بعد اعتماد مسير الشهر أو صرفه.'])->withInput();
        }

        $attributes = [
            'hr_employee_id' => $employee->id,
            'amount' => $validated['amount'],
            'reason' => $validated['reason'],
            'date' => $validated['date'],
            'created_by' => $request->user()->getSchoolActorId(),
        ];

        $adjustment = $validated['type'] === 'bonus'
            ? HrBonus::create($attributes)
            : HrDeducation::create($attributes);

        AuditLog::log('hr_'.$validated['type'].'_created', $adjustment, null, $attributes);

        return back()->with('success', $validated['type'] === 'bonus' ? 'تم تسجيل المكافأة.' : 'تم تسجيل الخصم.');
    }

    public function generatePayroll(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $payroll = DB::transaction(function () use ($validated, $request): HrPayroll {
            $employee = HrEmployee::query()->lockForUpdate()->findOrFail($validated['hr_employee_id']);

            if ($employee->payrolls()->where('year', $validated['year'])->where('month', $validated['month'])->exists()) {
                throw ValidationException::withMessages([
                    'hr_employee_id' => 'يوجد مسير لهذا الموظف في الشهر المحدد.',
                ]);
            }

            $totals = HrPayroll::totalsFor($employee, $validated['year'], $validated['month']);
            $payroll = HrPayroll::create([
                'hr_employee_id' => $employee->id,
                'month' => $validated['month'],
                'year' => $validated['year'],
                ...$totals,
                'status' => 'draft',
                'processed_by' => $request->user()->getSchoolActorId(),
            ]);

            $employee->bonuses()
                ->whereYear('date', $validated['year'])
                ->whereMonth('date', $validated['month'])
                ->whereNull('hr_payroll_id')
                ->update(['hr_payroll_id' => $payroll->id]);
            $employee->deductions()
                ->whereYear('date', $validated['year'])
                ->whereMonth('date', $validated['month'])
                ->whereNull('hr_payroll_id')
                ->update(['hr_payroll_id' => $payroll->id]);

            AuditLog::log('hr_payroll_created', $payroll, null, [
                'hr_employee_id' => $employee->id,
                'period' => $payroll->period(),
                'net_salary' => $payroll->net_salary,
            ]);

            return $payroll;
        });

        return back()->with('success', 'تم إنشاء مسير الرواتب كمسودة للمراجعة.');
    }

    public function updatePayrollStatus(Request $request, HrPayroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'paid'])],
        ]);

        DB::transaction(function () use ($request, $payroll, $validated): void {
            $lockedPayroll = HrPayroll::query()->lockForUpdate()->findOrFail($payroll->id);
            $nextStatus = $validated['status'];
            $isValidTransition = ($lockedPayroll->status === 'draft' && $nextStatus === 'approved')
                || ($lockedPayroll->status === 'approved' && $nextStatus === 'paid');

            if (! $isValidTransition) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن تنفيذ هذه الخطوة على حالة المسير الحالية.',
                ]);
            }

            $oldStatus = $lockedPayroll->status;
            $lockedPayroll->update([
                'status' => $nextStatus,
                'processed_by' => $request->user()->getSchoolActorId(),
                'paid_at' => $nextStatus === 'paid' ? now() : null,
            ]);
            AuditLog::log('hr_payroll_'.$nextStatus, $lockedPayroll, ['status' => $oldStatus], ['status' => $nextStatus]);
        });

        return back()->with('success', $validated['status'] === 'paid' ? 'تم تسجيل صرف المسير.' : 'تم اعتماد المسير.');
    }

    private function isLinkableStaff(int $userId): bool
    {
        return User::query()
            ->whereKey($userId)
            ->where(function (Builder $query): void {
                $query->whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', 'Teacher')->where('roles.guard_name', 'web'))
                    ->orWhere('role', 'legacy_admin');
            })
            ->exists();
    }
}
