@extends('layouts.app')

@section('title', 'الموارد البشرية')
@section('page-title', 'الموظفون والرواتب')

@section('content')
@can('hr.employees.manage')
<section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
    <h3 class="font-bold text-gray-800 mb-4">إضافة قسم إداري</h3>
    <form method="POST" action="{{ route('dashboard.admin.hr.departments.store') }}" class="grid grid-cols-1 md:grid-cols-[1fr_1fr_2fr_auto] gap-3">
        @csrf
        <input name="name" required maxlength="255" placeholder="اسم القسم" class="rounded-xl border-gray-200 text-sm">
        <input name="code" maxlength="50" placeholder="الرمز (اختياري)" dir="ltr" class="rounded-xl border-gray-200 text-sm">
        <input name="description" maxlength="2000" placeholder="الوصف (اختياري)" class="rounded-xl border-gray-200 text-sm">
        <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm">إضافة القسم</button>
    </form>
</section>
@endcan

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    @can('hr.employees.manage')
    @can('hr.payroll.manage')
    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">إضافة موظف</h3>
        <form method="POST" action="{{ route('dashboard.admin.hr.employees.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            <input name="employee_number" required maxlength="50" placeholder="الرقم الوظيفي" dir="ltr" class="rounded-xl border-gray-200 text-sm">
            <select name="user_id" class="rounded-xl border-gray-200 text-sm">
                <option value="">دون حساب مستخدم</option>
                @foreach($availableUsers as $user)
                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                @endforeach
            </select>
            <input name="first_name" required maxlength="100" placeholder="الاسم الأول" class="rounded-xl border-gray-200 text-sm">
            <input name="last_name" required maxlength="100" placeholder="اسم العائلة" class="rounded-xl border-gray-200 text-sm">
            <input name="position" required maxlength="100" placeholder="المسمى الوظيفي" class="rounded-xl border-gray-200 text-sm">
            <select name="department_id" class="rounded-xl border-gray-200 text-sm">
                <option value="">دون قسم</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                @endforeach
            </select>
            <input name="hire_date" type="date" required aria-label="تاريخ التعيين" class="rounded-xl border-gray-200 text-sm">
            <input name="base_salary" type="number" step="0.01" min="0" required placeholder="الراتب الأساسي" class="rounded-xl border-gray-200 text-sm">
            <input name="phone" maxlength="30" placeholder="رقم الجوال" class="rounded-xl border-gray-200 text-sm">
            <select name="status" required class="rounded-xl border-gray-200 text-sm">
                <option value="active">نشط</option>
                <option value="on_leave">في إجازة</option>
                <option value="suspended">موقوف</option>
                <option value="terminated">منتهي الخدمة</option>
            </select>
            <textarea name="address" maxlength="2000" placeholder="العنوان (اختياري)" class="rounded-xl border-gray-200 text-sm sm:col-span-2"></textarea>
            <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white sm:col-span-2">حفظ ملف الموظف</button>
        </form>
    </section>
    @endcan
    @endcan

    <section class="space-y-5">
        @can('hr.payroll.manage')
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-bold text-gray-800 mb-4">تسجيل مكافأة أو خصم</h3>
            <form method="POST" action="{{ route('dashboard.admin.hr.adjustments.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf
                <select name="hr_employee_id" required class="rounded-xl border-gray-200 text-sm">
                    <option value="">اختر الموظف</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                    @endforeach
                </select>
                <select name="type" required class="rounded-xl border-gray-200 text-sm">
                    <option value="bonus">مكافأة</option>
                    <option value="deduction">خصم</option>
                </select>
                <input name="amount" type="number" step="0.01" min="0.01" required placeholder="المبلغ" class="rounded-xl border-gray-200 text-sm">
                <input name="date" type="date" required value="{{ now()->toDateString() }}" aria-label="التاريخ" class="rounded-xl border-gray-200 text-sm">
                <input name="reason" required maxlength="255" placeholder="السبب" class="rounded-xl border-gray-200 text-sm sm:col-span-2">
                <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm sm:col-span-2">حفظ التعديل المالي</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-bold text-gray-800 mb-4">إنشاء مسير راتب</h3>
            <form method="POST" action="{{ route('dashboard.admin.hr.payrolls.store') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_100px_100px_auto] gap-3">
                @csrf
                <select name="hr_employee_id" required class="rounded-xl border-gray-200 text-sm">
                    <option value="">اختر الموظف</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                    @endforeach
                </select>
                <input name="month" type="number" min="1" max="12" value="{{ now()->month }}" required aria-label="الشهر" class="rounded-xl border-gray-200 text-sm">
                <input name="year" type="number" min="2000" max="2100" value="{{ now()->year }}" required aria-label="السنة" class="rounded-xl border-gray-200 text-sm">
                <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white">إنشاء المسير</button>
            </form>
        </div>
        @endcan
    </section>
</div>

<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">الموظفون ({{ $employees->count() }})</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-right text-sm">
            <thead class="text-gray-500 bg-gray-50"><tr><th class="p-3">الموظف</th><th class="p-3">الرقم الوظيفي</th><th class="p-3">القسم والمسمى</th>@can('hr.payroll.view')<th class="p-3">الراتب</th>@endcan<th class="p-3">الحالة</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($employees as $employee)
                    <tr>
                        <td class="p-3 font-medium">{{ $employee->full_name }}<div class="text-xs text-gray-500">{{ $employee->user?->email }}</div>
                            @can('hr.employees.manage')
                            <details class="mt-2"><summary class="cursor-pointer text-xs text-noon-700">تعديل بيانات الموظف</summary>
                                <form method="POST" action="{{ route('dashboard.admin.hr.employees.update', $employee) }}" class="mt-3 grid min-w-[700px] grid-cols-2 gap-2 rounded-xl bg-gray-50 p-3 text-xs">
                                    @csrf @method('PUT')
                                    <input name="first_name" value="{{ $employee->first_name }}" required class="rounded-lg border-gray-200 text-xs" aria-label="الاسم الأول">
                                    <input name="last_name" value="{{ $employee->last_name }}" required class="rounded-lg border-gray-200 text-xs" aria-label="اسم العائلة">
                                    <input name="employee_number" value="{{ $employee->employee_number }}" required class="rounded-lg border-gray-200 text-xs" aria-label="الرقم الوظيفي" dir="ltr">
                                    <input name="position" value="{{ $employee->position }}" required class="rounded-lg border-gray-200 text-xs" aria-label="المسمى الوظيفي">
                                    <select name="user_id" class="rounded-lg border-gray-200 text-xs"><option value="">دون حساب</option>@foreach($availableUsers as $user)<option value="{{ $user->id }}" @selected($employee->user_id === $user->id)>{{ $user->name }}</option>@endforeach</select>
                                    <select name="department_id" class="rounded-lg border-gray-200 text-xs"><option value="">دون قسم</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected($employee->department_id === $department->id)>{{ $department->name }}</option>@endforeach</select>
                                    <input name="hire_date" type="date" value="{{ $employee->hire_date->format('Y-m-d') }}" required class="rounded-lg border-gray-200 text-xs" aria-label="تاريخ التعيين">
                                    @can('hr.payroll.manage')<input name="base_salary" type="number" step="0.01" min="0" value="{{ $employee->base_salary }}" required class="rounded-lg border-gray-200 text-xs" aria-label="الراتب الأساسي">@endcan
                                    <input name="phone" value="{{ $employee->phone }}" class="rounded-lg border-gray-200 text-xs" aria-label="رقم الهاتف">
                                    <select name="status" required class="rounded-lg border-gray-200 text-xs">@foreach(['active' => 'نشط', 'on_leave' => 'في إجازة', 'suspended' => 'موقوف', 'terminated' => 'منتهي الخدمة'] as $value => $label)<option value="{{ $value }}" @selected($employee->status === $value)>{{ $label }}</option>@endforeach</select>
                                    <textarea name="address" class="rounded-lg border-gray-200 text-xs col-span-2" aria-label="العنوان">{{ $employee->address }}</textarea>
                                    <button class="rounded-lg bg-noon-700 px-3 py-2 text-xs text-white col-span-2">حفظ التعديلات</button>
                                </form>
                            </details>
                            @endcan
                        </td>
                        <td class="p-3" dir="ltr">{{ $employee->employee_number }}</td>
                        <td class="p-3">{{ $employee->department?->name ?? '—' }} · {{ $employee->position }}</td>
                        @can('hr.payroll.view')<td class="p-3">{{ number_format((float) $employee->base_salary, 2) }} ر.س</td>@endcan
                        <td class="p-3">{{ ['active' => 'نشط', 'on_leave' => 'إجازة', 'suspended' => 'موقوف', 'terminated' => 'منتهي الخدمة'][$employee->status] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-gray-500">لا يوجد موظفون مسجلون.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@can('hr.payroll.view')
<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">مسيرات الرواتب</h3>
    <div class="space-y-3">
        @forelse($payrolls as $payroll)
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-gray-100 pb-3">
                <div><div class="font-semibold">{{ $payroll->employee->full_name }} · {{ $payroll->period() }}</div><div class="text-xs text-gray-500">أساسي {{ number_format((float) $payroll->base_salary, 2) }} + مكافآت {{ number_format((float) $payroll->total_bonuses, 2) }} − خصومات {{ number_format((float) $payroll->total_deductions, 2) }} = <strong>{{ number_format((float) $payroll->net_salary, 2) }} ر.س</strong></div></div>
                <div class="flex items-center gap-3">
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs">{{ ['draft' => 'مسودة', 'approved' => 'معتمد', 'paid' => 'مصروف'][$payroll->status] }}</span>
                    @can('hr.payroll.manage')
                    @if($payroll->status === 'draft' || $payroll->status === 'approved')
                        <form method="POST" action="{{ route('dashboard.admin.hr.payrolls.status', $payroll) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="{{ $payroll->status === 'draft' ? 'approved' : 'paid' }}">
                            <button class="rounded-lg bg-noon-700 px-3 py-2 text-xs text-white">{{ $payroll->status === 'draft' ? 'اعتماد المسير' : 'تسجيل الصرف' }}</button>
                        </form>
                    @endif
                    @endcan
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">لا توجد مسيرات رواتب.</p>
        @endforelse
    </div>
    @if($payrolls->hasPages()) <div class="mt-4">{{ $payrolls->links() }}</div> @endif
</section>
@endcan
@endsection
