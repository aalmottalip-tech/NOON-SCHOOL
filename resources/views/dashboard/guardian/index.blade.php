@extends('layouts.app')

@section('title', 'لوحة ولي الأمر')
@section('page-title', 'لوحة ولي الأمر')

@section('content')
{{-- Welcome --}}
<div class="bg-gradient-to-r from-noon-600 to-noon-800 rounded-2xl p-6 text-white mb-6 shadow-md">
    <h2 class="text-xl font-bold mb-1">أهلاً، {{ auth()->user()->name }} 👋</h2>
    <p class="text-noon-200 text-sm">
        {{ $stats['children_count'] }}
        {{ $stats['children_count'] == 1 ? 'طالب مسجّل' : 'طلاب مسجّلون' }}
    </p>
</div>

{{-- Children Cards --}}
<div id="children">
@forelse($stats['children'] as $child)
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-noon-100 rounded-full flex items-center justify-center text-noon-700 font-bold text-lg flex-shrink-0">
                {{ mb_substr($child->name, 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="font-bold text-gray-800">{{ $child->name }}</h3>
                @if($child->activeEnrollment)
                    @php $enrollment = $child->activeEnrollment; @endphp
                    <p class="text-sm text-gray-500 truncate">
                        📚 {{ $enrollment->section?->grade?->name }}
                        — 🏫 {{ $enrollment->section?->name }}
                        ({{ $enrollment->academic_year }})
                    </p>
                @else
                    <p class="text-sm text-gray-400">لا يوجد قيد دراسي نشط</p>
                @endif
                @if($child->activeEnrollment?->termResults?->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($child->activeEnrollment->termResults as $termResult)
                            <span class="rounded-lg bg-gray-50 px-2.5 py-1 text-xs text-gray-600">{{ $termResult->semester }} · {{ number_format((float) $termResult->average, 2) }}% · ترتيب {{ $termResult->rank_in_section ?? '—' }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
            <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-lg flex-shrink-0">نشط</span>
        </div>
    </div>
@empty
    <div class="bg-gray-50 border border-gray-200 rounded-2xl p-6 text-center mb-4">
        <div class="text-3xl mb-2">👨‍👧‍👦</div>
        <p class="text-gray-500 text-sm">لم يُربط أي طالب بحسابك بعد. يرجى مراجعة الإدارة.</p>
    </div>
@endforelse
</div>

@foreach($stats['children'] as $child)
    @if($child->activeEnrollment)
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-4">
            <h3 class="font-bold text-gray-800 mb-3">طلب نقل خارجي · {{ $child->name }}</h3>
            <form method="POST" action="{{ route('student.transfer-requests.store') }}" class="grid grid-cols-1 md:grid-cols-[1fr_2fr_auto] gap-3">
                @csrf
                <input type="hidden" name="student_enrollment_id" value="{{ $child->activeEnrollment->id }}">
                <input type="hidden" name="direction" value="out">
                <input name="school_name" required maxlength="255" placeholder="اسم المدرسة المطلوب النقل إليها" class="rounded-xl border-gray-200 text-sm">
                <input name="reason" maxlength="2000" placeholder="السبب (اختياري)" class="rounded-xl border-gray-200 text-sm">
                <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm">إرسال الطلب</button>
            </form>
        </div>
    @endif
@endforeach

@if($stats['transfer_requests']->isNotEmpty())
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-4">
        <h3 class="font-bold text-gray-800 mb-3">طلبات النقل المقدمة</h3>
        <div class="space-y-2">
            @foreach($stats['transfer_requests'] as $transfer)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gray-50 p-3 text-sm">
                    <span>{{ $transfer->enrollment->user->name }} · {{ $transfer->school_name }}</span>
                    <span class="text-xs">{{ ['pending' => 'قيد المراجعة', 'approved' => 'مقبول', 'rejected' => 'مرفوض'][$transfer->status] }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Fees Summary --}}
<div id="fees">
@if($stats['unpaid_invoices']->count())
    <div class="bg-red-50 border border-red-200 rounded-2xl p-5">
        <h3 class="font-bold text-red-800 mb-3">
            🧾 رسوم مستحقة ({{ $stats['unpaid_invoices']->count() }} فاتورة)
        </h3>
        <div class="space-y-2">
            @foreach($stats['unpaid_invoices'] as $invoice)
                <div class="flex items-center justify-between bg-white rounded-xl px-4 py-3 shadow-sm">
                    <div>
                        <span class="text-sm text-gray-700 font-medium">
                            {{ $invoice->description ?? $invoice->invoice_number }}
                        </span>
                        @if($invoice->due_date)
                            <p class="text-xs text-gray-400 mt-0.5">
                                استحقاق: {{ \Carbon\Carbon::parse($invoice->due_date)->format('Y/m/d') }}
                                @if(\Carbon\Carbon::parse($invoice->due_date)->isPast())
                                    <span class="text-red-500 font-medium"> (متأخرة)</span>
                                @endif
                            </p>
                        @endif
                    </div>
                    <span class="font-bold text-red-600 text-sm">
                        {{ number_format($invoice->total_amount - $invoice->paid_amount, 2) }} ر.س
                    </span>
                </div>
            @endforeach
        </div>
        <div class="border-t border-red-200 mt-3 pt-3 flex items-center justify-between">
            <span class="font-bold text-red-800">الإجمالي المستحق</span>
            <span class="font-bold text-red-800 text-lg">
                {{ number_format($stats['total_due'], 2) }} ر.س
            </span>
        </div>
    </div>
@else
    <div class="bg-green-50 border border-green-200 rounded-2xl p-5 text-center">
        <div class="text-3xl mb-2">✅</div>
        <p class="text-green-700 font-medium text-sm">جميع الرسوم محدّثة - شكراً لك!</p>
    </div>
@endif
</div>

{{-- Quick Links --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mt-4">
    <h3 class="font-bold text-gray-800 mb-4">الوصول السريع</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <a href="#children" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-gray-50 hover:bg-noon-50 border border-transparent hover:border-noon-200 transition-all group"><span class="text-2xl">👨‍👧‍👦</span><span class="text-xs font-medium text-gray-600 text-center">أبنائي</span></a>
        <a href="#fees" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-gray-50 hover:bg-noon-50 border border-transparent hover:border-noon-200 transition-all group"><span class="text-2xl">🧾</span><span class="text-xs font-medium text-gray-600 text-center">الرسوم الدراسية</span></a>
        <a href="{{ route('dashboard.timetable.mine') }}" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-gray-50 hover:bg-noon-50 border border-transparent hover:border-noon-200 transition-all group"><span class="text-2xl">📅</span><span class="text-xs font-medium text-gray-600 text-center">جداول الأبناء</span></a>
        <a href="{{ route('dashboard.attendance.mine') }}" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-gray-50 hover:bg-noon-50 border border-transparent hover:border-noon-200 transition-all group"><span class="text-2xl">✅</span><span class="text-xs font-medium text-gray-600 text-center">سجل الحضور</span></a>
        <a href="{{ route('announcements.mine') }}" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-gray-50 hover:bg-noon-50 border border-transparent hover:border-noon-200 transition-all group"><span class="text-2xl">📢</span><span class="text-xs font-medium text-gray-600 text-center">الإعلانات</span></a>
    </div>
</div>
@endsection
