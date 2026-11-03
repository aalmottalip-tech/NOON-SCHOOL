@extends('layouts.app')

@section('title', 'لوحة المدرس')
@section('page-title', 'لوحة تحكم المدرس')

@section('content')
@if($employee)
    {{-- Welcome Card --}}
    <div class="bg-gradient-to-r from-noon-600 to-noon-800 rounded-2xl p-6 text-white mb-6 shadow-md">
        <h2 class="text-xl font-bold mb-1">أهلاً، {{ auth()->user()->name }} 👋</h2>
        <p class="text-noon-200 text-sm">{{ $employee->position }} • {{ $employee->department?->name ?? 'قسم غير محدد' }}</p>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
            <div class="text-2xl mb-2">📖</div>
            <div class="text-2xl font-bold text-gray-800">{{ $stats['assigned_subjects'] ?? 0 }}</div>
            <div class="text-sm text-gray-500">مادة معيّنة</div>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
            <div class="text-2xl mb-2">❌</div>
            <div class="text-2xl font-bold text-gray-800">{{ $stats['today_absences'] ?? 0 }}</div>
            <div class="text-sm text-gray-500">غياب اليوم</div>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
            <div class="text-2xl mb-2">💰</div>
            <div class="text-2xl font-bold text-gray-800">{{ number_format($employee->base_salary, 0) }}</div>
            <div class="text-sm text-gray-500">الراتب الأساسي (ر.س)</div>
        </div>
    </div>

    {{-- Assigned Subjects --}}
    @if(!empty($stats['subjects']) && $stats['subjects']->count())
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-800 mb-4">موادي الدراسية</h3>
            <div class="space-y-2">
                @foreach($stats['subjects'] as $subject)
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-noon-100 rounded-lg flex items-center justify-center text-noon-700 font-bold text-sm">
                                {{ mb_substr($subject->code ?? $subject->name, 0, 2) }}
                            </div>
                            <div>
                                <div class="font-medium text-gray-800 text-sm">{{ $subject->name }}</div>
                                <div class="text-xs text-gray-500">{{ $subject->code }}</div>
                            </div>
                        </div>
                        <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded-lg">
                            {{ $subject->max_weekly_periods }} حصص/أسبوع
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Quick Actions --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mt-4">
        <h3 class="font-bold text-gray-800 mb-4">إجراءات سريعة</h3>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            @foreach([
                ['icon' => '✅', 'label' => 'تسجيل الحضور', 'route' => 'dashboard.teacher.attendance'],
                ['icon' => '📝', 'label' => 'إدخال الدرجات', 'route' => 'dashboard.teacher.exams'],
                ['icon' => '📅', 'label' => 'الجدول الأسبوعي', 'route' => 'dashboard.timetable.mine'],
            ] as $action)
                <a href="{{ route($action['route']) }}" class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-dashed border-gray-200 hover:border-noon-300 hover:bg-noon-50 transition-all group">
                    <span class="text-2xl">{{ $action['icon'] }}</span>
                    <span class="text-xs font-medium text-gray-600 group-hover:text-noon-700">{{ $action['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

@else
    <div class="bg-yellow-50 border border-yellow-200 rounded-2xl p-6 text-center">
        <div class="text-4xl mb-3">⚠️</div>
        <h3 class="font-bold text-yellow-800 mb-1">لم يُربط حسابك بملف موظف</h3>
        <p class="text-yellow-600 text-sm">يرجى مراجعة المدير لربط حسابك بملف الموظف.</p>
    </div>
@endif
@endsection
