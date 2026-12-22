@extends('layouts.app')

@section('title', 'الإدارة المالية')
@section('page-title', 'الفواتير وسندات القبض')

@section('content')
@can('finance.reports.view')
<div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="rounded-2xl bg-green-600 p-5 text-white">
        <div class="text-sm opacity-80">إجمالي المبالغ المحصلة</div>
        <div class="mt-1 text-2xl font-bold">{{ number_format((float) $totalCollected, 2) }} ر.س</div>
    </div>
    <div class="rounded-2xl bg-orange-500 p-5 text-white">
        <div class="text-sm opacity-80">الأرصدة المستحقة</div>
        <div class="mt-1 text-2xl font-bold">{{ number_format((float) $totalDue, 2) }} ر.س</div>
    </div>
</div>
@endcan

@can('finance.invoices.manage')
<section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
    <h3 class="font-bold text-gray-800 mb-4">إصدار فاتورة دراسية</h3>
    <form method="POST" action="{{ route('dashboard.admin.finance.invoices.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @csrf
        <select name="student_enrollment_id" required class="rounded-xl border-gray-200 text-sm">
            <option value="">اختر الطالب والقيد</option>
            @foreach($enrollments as $enrollment)
                <option value="{{ $enrollment->id }}" @selected(old('student_enrollment_id') == $enrollment->id)>
                    {{ $enrollment->user->name }} — {{ $enrollment->section->grade->name }} ({{ $enrollment->academic_year }})
                </option>
            @endforeach
        </select>
        <select name="guardian_id" class="rounded-xl border-gray-200 text-sm">
            <option value="">ولي أمر (اختياري)</option>
            @foreach($enrollments as $enrollment)
                @foreach($enrollment->user->guardians as $guardian)
                    <option value="{{ $guardian->id }}" @selected(old('guardian_id') == $guardian->id)>
                        {{ $guardian->name }} — {{ $enrollment->user->name }}
                    </option>
                @endforeach
            @endforeach
        </select>
        <input name="invoice_number" required maxlength="100" value="{{ old('invoice_number') }}" placeholder="رقم الفاتورة" dir="ltr" class="rounded-xl border-gray-200 text-sm">
        <input name="total_amount" type="number" step="0.01" min="0.01" required value="{{ old('total_amount') }}" placeholder="المبلغ (ر.س)" class="rounded-xl border-gray-200 text-sm">
        <input name="due_date" type="date" required value="{{ old('due_date') }}" aria-label="تاريخ الاستحقاق" class="rounded-xl border-gray-200 text-sm">
        <input name="academic_year" required pattern="\d{4}-\d{4}" value="{{ old('academic_year', '2026-2027') }}" aria-label="السنة الدراسية" class="rounded-xl border-gray-200 text-sm">
        <input name="semester" required maxlength="100" value="{{ old('semester', 'الفصل الأول') }}" placeholder="الفصل الدراسي" class="rounded-xl border-gray-200 text-sm">
        <input name="description" maxlength="2000" value="{{ old('description') }}" placeholder="وصف الفاتورة" class="rounded-xl border-gray-200 text-sm md:col-span-2">
        <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white">إصدار الفاتورة</button>
    </form>
</section>
@endcan

<section class="space-y-4">
    @forelse($invoices as $invoice)
        <article class="bg-white rounded-2xl border border-gray-100 p-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-bold text-gray-800">{{ $invoice->invoice_number }}</h3>
                        <span class="rounded-full px-2.5 py-1 text-xs {{ $invoice->status === 'paid' ? 'bg-green-100 text-green-700' : ($invoice->status === 'partial' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                            {{ ['paid' => 'مدفوعة', 'partial' => 'مدفوعة جزئياً', 'unpaid' => 'غير مدفوعة'][$invoice->status] }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-gray-600">{{ $invoice->enrollment->user->name }} — {{ $invoice->enrollment->section->grade->name }} / {{ $invoice->enrollment->section->name }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $invoice->description }} · الاستحقاق {{ $invoice->due_date->format('Y/m/d') }}</p>
                </div>
                <div class="grid grid-cols-3 gap-4 text-left text-sm">
                    <div><div class="text-gray-500">الإجمالي</div><div class="font-bold">{{ number_format((float) $invoice->total_amount, 2) }}</div></div>
                    <div><div class="text-gray-500">المدفوع</div><div class="font-bold text-green-700">{{ number_format((float) $invoice->paid_amount, 2) }}</div></div>
                    <div><div class="text-gray-500">المتبقي</div><div class="font-bold text-red-700">{{ number_format($invoice->remaining_balance, 2) }}</div></div>
                </div>
            </div>

            @can('finance.payments.manage')
            @if($invoice->remaining_balance > 0)
                <form method="POST" action="{{ route('dashboard.admin.finance.payments.store', $invoice) }}" class="mt-4 grid grid-cols-1 md:grid-cols-5 gap-2 border-t border-gray-100 pt-4">
                    @csrf
                    <input name="amount_paid" type="number" step="0.01" min="0.01" max="{{ $invoice->remaining_balance }}" required placeholder="مبلغ السداد" class="rounded-lg border-gray-200 text-sm">
                    <input name="payment_date" type="date" value="{{ now()->toDateString() }}" required aria-label="تاريخ السداد" class="rounded-lg border-gray-200 text-sm">
                    <select name="payment_method" required class="rounded-lg border-gray-200 text-sm">
                        <option value="cash">نقداً</option>
                        <option value="bank_transfer">تحويل بنكي</option>
                        <option value="card">بطاقة</option>
                        <option value="online">إلكتروني</option>
                    </select>
                    <input name="reference_number" maxlength="255" placeholder="رقم مرجعي (اختياري)" class="rounded-lg border-gray-200 text-sm">
                    <button class="rounded-lg bg-green-700 px-3 py-2 text-sm text-white">تسجيل سند قبض</button>
                </form>
            @endif
            @endcan

            @if($invoice->payments->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach($invoice->payments as $payment)
                        <span class="rounded-lg bg-gray-50 px-3 py-1.5 text-xs text-gray-600">
                            {{ $payment->payment_date->format('Y/m/d') }} · {{ number_format((float) $payment->amount_paid, 2) }} ر.س · {{ $payment->reference_number ?: ['cash' => 'نقداً', 'bank_transfer' => 'تحويل', 'card' => 'بطاقة', 'online' => 'إلكتروني'][$payment->payment_method] }}
                        </span>
                    @endforeach
                </div>
            @endif
        </article>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا توجد فواتير حتى الآن.</div>
    @endforelse
    @if($invoices->hasPages())
        <div class="bg-white rounded-xl p-4">{{ $invoices->links() }}</div>
    @endif
</section>
@endsection
