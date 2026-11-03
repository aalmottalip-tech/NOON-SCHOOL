@extends('layouts.app')

@section('title', 'سجل الحضور')
@section('page-title', 'سجل حضور الطلاب')

@section('content')
<section class="overflow-hidden rounded-2xl border border-gray-100 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[650px] text-right text-sm">
            <thead class="bg-gray-50 text-gray-500"><tr><th class="p-3">التاريخ</th><th class="p-3">الطالب</th><th class="p-3">الشعبة</th><th class="p-3">الحصة أو المادة</th><th class="p-3">الحالة</th><th class="p-3">ملاحظة</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($attendances as $attendance)
                    <tr><td class="p-3">{{ $attendance->date->format('Y/m/d') }}</td><td class="p-3">{{ $attendance->enrollment->user->name }}</td><td class="p-3">{{ $attendance->section->name }}</td><td class="p-3">{{ $attendance->timetableSlot?->subject?->name ?? 'اليوم الدراسي' }}</td><td class="p-3">{{ ['present' => 'حاضر', 'absent' => 'غائب', 'late' => 'متأخر', 'excused' => 'بعذر'][$attendance->status] }}</td><td class="p-3 text-gray-500">{{ $attendance->notes ?: '—' }}</td></tr>
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-gray-500">لا توجد سجلات حضور.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($attendances->hasPages())<div class="p-4">{{ $attendances->links() }}</div>@endif
</section>
@endsection
