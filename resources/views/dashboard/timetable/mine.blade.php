@extends('layouts.app')

@section('title', 'الجداول الدراسية')
@section('page-title', 'جدولي الدراسي')

@section('content')
<div class="space-y-5">
    @forelse($timetables as $timetable)
        <section class="bg-white rounded-2xl border border-gray-100 p-5">
            <div class="mb-4"><h3 class="font-bold text-gray-800">{{ $timetable->grade->name }} — {{ $timetable->section->name }}</h3><p class="mt-1 text-xs text-gray-500">{{ $timetable->academic_year }} · {{ $timetable->semester }}</p></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-right text-sm">
                    <thead class="bg-gray-50 text-gray-500"><tr><th class="p-3">اليوم</th><th class="p-3">الحصة</th><th class="p-3">الوقت</th><th class="p-3">المادة</th><th class="p-3">المعلم</th><th class="p-3">القاعة</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($timetable->slots->sortBy('period_number')->groupBy('day_of_week') as $day => $slots)
                            @foreach($slots as $slot)
                                <tr><td class="p-3">{{ ['sunday' => 'الأحد', 'monday' => 'الاثنين', 'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس'][$day] }}</td><td class="p-3">{{ $slot->period_number }}</td><td class="p-3" dir="ltr">{{ substr($slot->start_time, 0, 5) }}–{{ substr($slot->end_time, 0, 5) }}</td><td class="p-3">{{ $slot->is_break ? 'استراحة' : $slot->subject?->name }}</td><td class="p-3">{{ $slot->teacher?->full_name ?? '—' }}</td><td class="p-3">{{ $slot->room ?? '—' }}</td></tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(auth()->user()->isTeacher())
                <form method="POST" action="{{ route('dashboard.teacher.timetable.change-requests.store', $timetable) }}" class="mt-4 flex flex-col sm:flex-row gap-2 border-t border-gray-100 pt-4">
                    @csrf
                    @method('PUT')
                    <textarea name="proposed_change" required maxlength="2000" placeholder="اشرح التعديل المقترح" class="flex-1 rounded-xl border-gray-200 text-sm"></textarea>
                    <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm">إرسال طلب تعديل</button>
                </form>
            @endif
        </section>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا يوجد جدول معتمد مرتبط بحسابك حالياً.</div>
    @endforelse
</div>
@endsection
