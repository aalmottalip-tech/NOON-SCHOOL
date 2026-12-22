@extends('layouts.app')

@section('title', 'الحضور والغياب')
@section('page-title', 'سجلات الحضور والغياب')

@section('content')
<form method="GET" action="{{ route(auth()->user()->isAdmin() ? 'dashboard.admin.attendance.index' : 'dashboard.teacher.attendance') }}" class="bg-white rounded-2xl border border-gray-100 p-4 mb-5 grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-3">
    <select name="section_id" required class="rounded-xl border-gray-200 text-sm">
        <option value="">اختر الشعبة</option>
        @foreach($sections as $section)
            <option value="{{ $section->id }}" @selected($selectedSection?->id === $section->id)>{{ $section->grade->name }} — {{ $section->name }}</option>
        @endforeach
    </select>
    <input type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" required aria-label="تاريخ الحضور" class="rounded-xl border-gray-200 text-sm">
    <button class="rounded-xl bg-noon-700 px-5 py-2 text-sm text-white">عرض السجل</button>
</form>

@if($selectedSection)
    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800">حضور الطلاب · {{ $selectedSection->grade->name }} — {{ $selectedSection->name }}</h3>
                <p class="text-xs text-gray-500 mt-1">{{ $date }}</p>
            </div>
            <span class="rounded-lg bg-gray-50 px-3 py-1 text-xs text-gray-600">{{ $enrollments->count() }} طالب</span>
        </div>
        <form method="POST" action="{{ route('dashboard.attendance.students.store') }}">
            @csrf
            <input type="hidden" name="academic_section_id" value="{{ $selectedSection->id }}">
            <input type="hidden" name="date" value="{{ $date }}">
            <div class="space-y-3">
                @forelse($enrollments as $enrollment)
                    @php $attendanceRecord = $studentAttendance->get($enrollment->id); @endphp
                    <div class="grid grid-cols-1 md:grid-cols-[1fr_160px_1fr] gap-3 items-center border-b border-gray-100 pb-3">
                        <div class="font-medium text-sm">{{ $enrollment->user->name }}</div>
                        <select name="attendance[{{ $enrollment->id }}][status]" required class="rounded-lg border-gray-200 text-sm">
                            @foreach(['present' => 'حاضر', 'absent' => 'غائب', 'late' => 'متأخر', 'excused' => 'بعذر'] as $status => $label)
                                <option value="{{ $status }}" @selected($attendanceRecord?->status === $status || (!$attendanceRecord && $status === 'present'))>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input name="attendance[{{ $enrollment->id }}][notes]" value="{{ $attendanceRecord?->notes }}" maxlength="1000" placeholder="ملاحظة (اختياري)" class="rounded-lg border-gray-200 text-sm">
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-gray-500">لا يوجد طلاب بقيد نشط في هذه الشعبة.</p>
                @endforelse
            </div>
            @if($enrollments->isNotEmpty())
                <div class="mt-4 flex justify-end"><button class="rounded-xl bg-noon-700 px-5 py-2.5 text-sm text-white">حفظ حضور الطلاب</button></div>
            @endif
        </form>
    </section>
@endif

@if(auth()->user()->isAdmin())
    <section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
        <h3 class="font-bold text-gray-800 mb-1">حضور الموظفين</h3>
        <p class="text-xs text-gray-500 mb-4">تاريخ السجل: {{ $date }}</p>
        <form method="POST" action="{{ route('dashboard.admin.attendance.employees.store') }}">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <div class="space-y-3">
                @forelse($employees as $employee)
                    @php $record = $employeeAttendance->get($employee->id); @endphp
                    <div class="grid grid-cols-1 md:grid-cols-[1fr_140px_120px_120px_1fr] gap-2 items-center border-b border-gray-100 pb-3">
                        <span class="text-sm font-medium">{{ $employee->full_name }}</span>
                        <select name="attendance[{{ $employee->id }}][status]" required class="rounded-lg border-gray-200 text-sm">
                            @foreach(['present' => 'حاضر', 'absent' => 'غائب', 'late' => 'متأخر', 'leave' => 'إجازة'] as $status => $label)
                                <option value="{{ $status }}" @selected($record?->status === $status || (!$record && $status === 'present'))>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="time" name="attendance[{{ $employee->id }}][check_in_time]" value="{{ $record?->check_in_time }}" aria-label="وقت الحضور" class="rounded-lg border-gray-200 text-sm">
                        <input type="time" name="attendance[{{ $employee->id }}][check_out_time]" value="{{ $record?->check_out_time }}" aria-label="وقت الانصراف" class="rounded-lg border-gray-200 text-sm">
                        <input name="attendance[{{ $employee->id }}][notes]" value="{{ $record?->notes }}" maxlength="1000" placeholder="ملاحظة" class="rounded-lg border-gray-200 text-sm">
                    </div>
                @empty
                    <p class="text-sm text-gray-500">لا يوجد موظفون نشطون.</p>
                @endforelse
            </div>
            @if($employees->isNotEmpty())
                <div class="mt-4 flex justify-end"><button class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm">حفظ حضور الموظفين</button></div>
            @endif
        </form>
    </section>
@endif
@endsection
