@extends('layouts.app')

@section('title', 'لوحة الطالب')
@section('page-title', 'لوحة الطالب')

@section('content')
@if($stats['enrollment'])
    {{-- Welcome + Enrollment Info --}}
    <div class="bg-gradient-to-r from-noon-600 to-noon-800 rounded-2xl p-6 text-white mb-6 shadow-md">
        <h2 class="text-xl font-bold mb-1">أهلاً، {{ auth()->user()->name }} 👋</h2>
        <div class="flex flex-wrap gap-4 mt-2 text-noon-200 text-sm">
            <span>📚 {{ $stats['grade']?->name ?? 'غير محدد' }}</span>
            <span>🏫 {{ $stats['section']?->name ?? 'غير محدد' }}</span>
            <span>📅 {{ $stats['enrollment']->academic_year }}</span>
            <span class="bg-green-500 text-white text-xs px-2 py-0.5 rounded-full">
                {{ match($stats['enrollment']->status) {
                    'active' => 'نشط',
                    'transferred' => 'محوّل',
                    'graduated' => 'متخرّج',
                    'withdrawn' => 'منسحب',
                    'suspended' => 'موقوف',
                    default => $stats['enrollment']->status
                } }}
            </span>
        </div>
    </div>

    {{-- Attendance Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
            <div class="text-2xl mb-2">✅</div>
            <div class="text-2xl font-bold text-green-600">{{ $stats['attendance_present'] }}</div>
            <div class="text-sm text-gray-500">حضور</div>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
            <div class="text-2xl mb-2">❌</div>
            <div class="text-2xl font-bold text-red-500">{{ $stats['attendance_absent'] }}</div>
            <div class="text-sm text-gray-500">غياب</div>
        </div>
        @php
            $total = $stats['attendance_present'] + $stats['attendance_absent'];
            $percent = $total > 0 ? round(($stats['attendance_present'] / $total) * 100) : 100;
        @endphp
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 col-span-2">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm text-gray-500">نسبة الحضور</span>
                <span class="font-bold {{ $percent >= 80 ? 'text-green-600' : ($percent >= 60 ? 'text-yellow-600' : 'text-red-600') }}">
                    {{ $percent }}%
                </span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-2.5">
                <div class="h-2.5 rounded-full {{ $percent >= 80 ? 'bg-green-500' : ($percent >= 60 ? 'bg-yellow-500' : 'bg-red-500') }}"
                    style="width: {{ $percent }}%"></div>
            </div>
            <p class="text-xs text-gray-400 mt-1">
                {{ $percent >= 80 ? 'ممتاز - استمر!' : ($percent >= 60 ? 'مقبول - حاول التحسين' : 'تحذير: نسبة غياب عالية') }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <section id="exam-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-800 mb-4">نتائج الاختبارات المنشورة</h3>
            <div class="space-y-2">
                @forelse($stats['exam_results'] as $result)
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 p-3">
                        <div><p class="text-sm font-medium">{{ $result->exam->title }}</p><p class="text-xs text-gray-500">{{ $result->exam->subject->name }}</p></div>
                        <div class="text-left"><p class="font-bold">{{ number_format((float) $result->score_obtained, 2) }} / {{ number_format((float) $result->exam->max_score, 2) }}</p><p class="text-xs text-gray-500">{{ $result->grade_letter ?? '—' }}</p></div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">لا توجد نتائج منشورة.</p>
                @endforelse
            </div>
        </section>

        <section id="term-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-800 mb-4">النتائج الفصلية</h3>
            <div class="space-y-2">
                @forelse($stats['term_results'] as $result)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gray-50 p-3 text-sm">
                        <div><p class="font-medium">{{ $result->academic_year }} · {{ $result->semester }}</p><p class="text-xs text-gray-500">الترتيب: {{ $result->rank_in_section ?? '—' }}</p></div>
                        <div class="text-left"><p class="font-bold">{{ number_format((float) $result->average, 2) }}%</p><p class="text-xs text-gray-500">GPA {{ number_format((float) $result->gpa, 2) }} · {{ $result->status === 'passed' ? 'ناجح' : 'غير مجتاز' }}</p></div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">لم تصدر نتيجة فصلية بعد.</p>
                @endforelse
            </div>
        </section>
    </div>

    @if($stats['timetable'])
        <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mt-4">
            <div class="mb-4 flex items-center justify-between"><h3 class="font-bold text-gray-800">الجدول الدراسي الحالي</h3><a href="{{ route('dashboard.timetable.mine') }}" class="text-sm text-noon-700">عرض الجدول</a></div>
            <div class="overflow-x-auto"><table class="w-full min-w-[600px] text-right text-sm"><thead class="bg-gray-50 text-gray-500"><tr><th class="p-3">اليوم</th><th class="p-3">الحصة</th><th class="p-3">المادة</th><th class="p-3">المعلم</th><th class="p-3">القاعة</th></tr></thead><tbody class="divide-y divide-gray-100">
                @foreach($stats['timetable']->slots->sortBy('period_number') as $slot)
                    <tr><td class="p-3">{{ ['sunday' => 'الأحد', 'monday' => 'الاثنين', 'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس'][$slot->day_of_week] }}</td><td class="p-3">{{ $slot->period_number }}</td><td class="p-3">{{ $slot->is_break ? 'استراحة' : $slot->subject?->name }}</td><td class="p-3">{{ $slot->teacher?->full_name ?? '—' }}</td><td class="p-3">{{ $slot->room ?? '—' }}</td></tr>
                @endforeach
            </tbody></table></div>
        </section>
    @endif

    <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mt-4">
        <h3 class="font-bold text-gray-800 mb-4">طلب نقل خارجي</h3>
        <form method="POST" action="{{ route('student.transfer-requests.store') }}" class="grid grid-cols-1 md:grid-cols-[1fr_2fr_auto] gap-3">
            @csrf
            <input type="hidden" name="student_enrollment_id" value="{{ $stats['enrollment']->id }}">
            <input type="hidden" name="direction" value="out">
            <input name="school_name" required maxlength="255" placeholder="اسم المدرسة المطلوب النقل إليها" class="rounded-xl border-gray-200 text-sm">
            <input name="reason" maxlength="2000" placeholder="سبب النقل (اختياري)" class="rounded-xl border-gray-200 text-sm">
            <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm">إرسال الطلب</button>
        </form>
    </section>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mt-4">
        <h3 class="font-bold text-gray-800 mb-4">الوصول السريع</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <a href="{{ route('dashboard.timetable.mine') }}" class="rounded-xl bg-gray-50 p-4 text-center text-sm hover:bg-noon-50">📅 الجدول الدراسي</a>
            <a href="#exam-results" class="rounded-xl bg-gray-50 p-4 text-center text-sm hover:bg-noon-50">📝 نتائجي</a>
            <a href="{{ route('dashboard.attendance.mine') }}" class="rounded-xl bg-gray-50 p-4 text-center text-sm hover:bg-noon-50">✅ سجل الحضور</a>
            <a href="{{ route('dashboard.documents.index') }}" class="rounded-xl bg-gray-50 p-4 text-center text-sm hover:bg-noon-50">📁 وثائقي</a>
            <a href="{{ route('announcements.mine') }}" class="rounded-xl bg-gray-50 p-4 text-center text-sm hover:bg-noon-50">📢 الإعلانات</a>
        </div>
    </div>

@else
    <div class="bg-yellow-50 border border-yellow-200 rounded-2xl p-6 text-center">
        <div class="text-4xl mb-3">📋</div>
        <h3 class="font-bold text-yellow-800 mb-1">لا يوجد قيد دراسي نشط</h3>
        <p class="text-yellow-600 text-sm">يرجى مراجعة الإدارة لتسجيل قيدك الدراسي.</p>
    </div>
@endif
@endsection
