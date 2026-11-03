@extends('layouts.app')

@section('title', 'الجداول الدراسية')
@section('page-title', 'إدارة الجداول الدراسية')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">إنشاء نسخة جدول</h3>
        <form method="POST" action="{{ route('dashboard.admin.timetable.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            <select name="academic_grade_id" required class="rounded-xl border-gray-200 text-sm">
                <option value="">اختر الصف</option>
                @foreach($grades as $grade)<option value="{{ $grade->id }}">{{ $grade->name }}</option>@endforeach
            </select>
            <select name="academic_section_id" required class="rounded-xl border-gray-200 text-sm">
                <option value="">اختر الشعبة</option>
                @foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->grade->name }} — {{ $section->name }}</option>@endforeach
            </select>
            <input name="name" required maxlength="255" placeholder="اسم النسخة" class="rounded-xl border-gray-200 text-sm">
            <input name="academic_year" required pattern="\d{4}-\d{4}" value="2026-2027" aria-label="السنة الدراسية" class="rounded-xl border-gray-200 text-sm">
            <input name="semester" required maxlength="100" value="الفصل الأول" aria-label="الفصل الدراسي" class="rounded-xl border-gray-200 text-sm">
            <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white">إنشاء مسودة</button>
        </form>
    </section>

    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">تسجيل عدم توافر معلم</h3>
        <form method="POST" action="{{ route('dashboard.admin.timetable.availability.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            <select name="hr_employee_id" required class="rounded-xl border-gray-200 text-sm">
                <option value="">اختر المعلم</option>
                @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>@endforeach
            </select>
            <select name="day_of_week" required class="rounded-xl border-gray-200 text-sm">
                @foreach(['sunday' => 'الأحد', 'monday' => 'الاثنين', 'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس'] as $day => $label)
                    <option value="{{ $day }}">{{ $label }}</option>
                @endforeach
            </select>
            <input name="period_number" type="number" min="1" max="12" required placeholder="رقم الحصة" class="rounded-xl border-gray-200 text-sm">
            <input name="reason" maxlength="255" placeholder="السبب (اختياري)" class="rounded-xl border-gray-200 text-sm">
            <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm sm:col-span-2">حفظ عدم التوافر</button>
        </form>
    </section>
</div>

<section class="space-y-4 mt-5">
    @forelse($timetables as $timetable)
        <article class="bg-white rounded-2xl border border-gray-100 p-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-bold text-gray-800">{{ $timetable->name }}</h3>
                        <span class="rounded-full px-2.5 py-1 text-xs {{ $timetable->status === 'active' ? 'bg-green-100 text-green-700' : ($timetable->status === 'draft' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-600') }}">{{ ['active' => 'معتمد', 'draft' => 'مسودة', 'archived' => 'مؤرشف'][$timetable->status] }}</span>
                        @if($timetable->is_default)<span class="text-xs text-green-700">النسخة الافتراضية</span>@endif
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ $timetable->grade->name }} — {{ $timetable->section->name }} · {{ $timetable->academic_year }} · {{ $timetable->semester }}</p>
                </div>
                @if($timetable->status === 'draft')
                    <form method="POST" action="{{ route('dashboard.admin.timetable.activate', $timetable) }}">
                        @csrf
                        <button class="rounded-xl bg-green-700 px-4 py-2 text-xs text-white">اعتماد هذا الجدول</button>
                    </form>
                @endif
            </div>

            @if($timetable->conflicts->isNotEmpty())
                <div class="mt-3 space-y-1">
                    @foreach($timetable->conflicts as $conflict)
                        <p class="text-xs {{ $conflict->resolved ? 'text-gray-500' : 'text-red-700' }}">⚠ {{ $conflict->description }} {{ $conflict->resolved ? '(محلول)' : '(غير محلول)' }}</p>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[700px] text-right text-xs">
                    <thead class="bg-gray-50 text-gray-500"><tr><th class="p-2">اليوم</th><th class="p-2">الحصة</th><th class="p-2">الوقت</th><th class="p-2">المادة</th><th class="p-2">المعلم</th><th class="p-2">القاعة</th><th class="p-2"></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($timetable->slots->sortBy(['day_of_week', 'period_number']) as $slot)
                            <tr><td class="p-2">{{ ['sunday' => 'الأحد', 'monday' => 'الاثنين', 'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس'][$slot->day_of_week] }}</td><td class="p-2">{{ $slot->period_number }}</td><td class="p-2" dir="ltr">{{ substr($slot->start_time, 0, 5) }}–{{ substr($slot->end_time, 0, 5) }}</td><td class="p-2">{{ $slot->is_break ? 'استراحة' : $slot->subject?->name }}</td><td class="p-2">{{ $slot->teacher?->full_name ?? '—' }}</td><td class="p-2">{{ $slot->room ?? '—' }}</td><td class="p-2">@if($timetable->status === 'draft')<form method="POST" action="{{ route('dashboard.admin.timetable.slots.destroy', [$timetable, $slot]) }}">@csrf @method('DELETE')<button class="text-red-600">حذف</button></form>@endif</td></tr>
                        @empty
                            <tr><td colspan="7" class="p-4 text-center text-gray-500">لا توجد حصص في هذه النسخة.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($timetable->status === 'draft')
                <form method="POST" action="{{ route('dashboard.admin.timetable.slots.store', $timetable) }}" class="mt-4 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2 border-t border-gray-100 pt-4">
                    @csrf
                    <select name="day_of_week" required class="rounded-lg border-gray-200 text-xs">@foreach(['sunday' => 'الأحد', 'monday' => 'الاثنين', 'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس'] as $day => $label)<option value="{{ $day }}">{{ $label }}</option>@endforeach</select>
                    <input name="period_number" type="number" min="1" max="12" required placeholder="الحصة" class="rounded-lg border-gray-200 text-xs">
                    <input name="start_time" type="time" required aria-label="بداية الحصة" class="rounded-lg border-gray-200 text-xs">
                    <input name="end_time" type="time" required aria-label="نهاية الحصة" class="rounded-lg border-gray-200 text-xs">
                    <select name="academic_subject_id" class="rounded-lg border-gray-200 text-xs"><option value="">المادة</option>@foreach($subjects->where('academic_grade_id', $timetable->academic_grade_id) as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
                    <select name="hr_employee_id" class="rounded-lg border-gray-200 text-xs"><option value="">المعلم</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>@endforeach</select>
                    <input name="room" maxlength="100" placeholder="القاعة" class="rounded-lg border-gray-200 text-xs">
                    <label class="inline-flex items-center gap-1 text-xs"><input type="checkbox" name="is_break" value="1"> استراحة</label>
                    <button class="rounded-lg bg-noon-700 py-2 text-xs text-white sm:col-span-4 lg:col-span-8">إضافة الحصة</button>
                </form>
            @endif
        </article>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا توجد جداول دراسية بعد.</div>
    @endforelse
    @if($timetables->hasPages())<div class="bg-white rounded-xl p-4">{{ $timetables->links() }}</div>@endif
</section>

<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">طلبات تعديل الجدول</h3>
    <div class="space-y-3">
        @forelse($changeRequests as $changeRequest)
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-gray-100 pb-3">
                <div><p class="text-sm font-medium">{{ $changeRequest->teacher->full_name }} · {{ $changeRequest->timetable->section->name }}</p><p class="text-xs text-gray-600">{{ $changeRequest->proposed_change }}</p><p class="text-xs text-gray-500 mt-1">الحالة: {{ ['pending' => 'بانتظار المراجعة', 'approved' => 'مقبول', 'rejected' => 'مرفوض'][$changeRequest->status] }} {{ $changeRequest->review_notes }}</p></div>
                @if($changeRequest->status === 'pending')
                    <form method="POST" action="{{ route('dashboard.admin.timetable.change-requests.review', $changeRequest) }}" class="flex flex-wrap gap-2">
                        @csrf @method('PUT')
                        <input name="review_notes" maxlength="2000" placeholder="ملاحظة" class="rounded-lg border-gray-200 text-xs">
                        <button name="status" value="approved" class="rounded-lg bg-green-700 px-3 py-2 text-xs text-white">موافقة</button>
                        <button name="status" value="rejected" class="rounded-lg bg-red-700 px-3 py-2 text-xs text-white">رفض</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-sm text-gray-500">لا توجد طلبات تعديل.</p>
        @endforelse
    </div>
</section>
@endsection
