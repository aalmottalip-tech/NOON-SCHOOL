@extends('layouts.app')

@section('title', 'لوحة المدير')
@section('page-title', 'لوحة تحكم المدير')

@section('content')
<!-- Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center text-xl">👨‍🎓</div>
            <span class="text-xs text-gray-400">إجمالي</span>
        </div>
        <div class="text-2xl font-bold text-gray-800">{{ number_format($stats['total_students']) }}</div>
        <div class="text-sm text-gray-500 mt-0.5">طالب مسجّل</div>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center text-xl">👩‍🏫</div>
            <span class="text-xs text-gray-400">إجمالي</span>
        </div>
        <div class="text-2xl font-bold text-gray-800">{{ number_format($stats['total_teachers']) }}</div>
        <div class="text-sm text-gray-500 mt-0.5">مدرس</div>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center text-xl">📚</div>
            <span class="text-xs text-gray-400">نشطة</span>
        </div>
        <div class="text-2xl font-bold text-gray-800">{{ number_format($stats['total_sections']) }}</div>
        <div class="text-sm text-gray-500 mt-0.5">شعبة دراسية</div>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-yellow-100 rounded-xl flex items-center justify-center text-xl">✅</div>
            <span class="text-xs text-gray-400">نشط</span>
        </div>
        <div class="text-2xl font-bold text-gray-800">{{ number_format($stats['total_enrollments']) }}</div>
        <div class="text-sm text-gray-500 mt-0.5">قيد دراسي فعال</div>
    </div>
</div>

<!-- Financial Summary -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
    <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl p-5 text-white shadow-md">
        <div class="text-sm font-medium opacity-80 mb-1">إجمالي المحصّل</div>
        <div class="text-3xl font-bold">{{ number_format($stats['total_collected'], 2) }}</div>
        <div class="text-sm opacity-70 mt-1">ريال سعودي</div>
    </div>
    <div class="bg-gradient-to-br from-orange-500 to-red-500 rounded-2xl p-5 text-white shadow-md">
        <div class="text-sm font-medium opacity-80 mb-1">رسوم متأخرة</div>
        <div class="text-3xl font-bold">{{ number_format($stats['total_pending'], 2) }}</div>
        <div class="text-sm opacity-70 mt-1">فواتير: {{ $stats['unpaid_invoices'] + $stats['partial_invoices'] }}</div>
    </div>
    <div class="bg-gradient-to-br from-noon-600 to-noon-800 rounded-2xl p-5 text-white shadow-md">
        <div class="text-sm font-medium opacity-80 mb-1">الموظفون النشطون</div>
        <div class="text-3xl font-bold">{{ number_format($stats['total_employees']) }}</div>
        <div class="text-sm opacity-70 mt-1">من أصل {{ $stats['total_employees'] }} موظف</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
    <h3 class="font-bold text-gray-800 mb-4">إجراءات سريعة</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach([
            ['icon' => '👨‍🎓', 'label' => 'إضافة طالب', 'route' => 'dashboard.admin.students.create'],
            ['icon' => '👩‍🏫', 'label' => 'إدارة الموظفين', 'route' => 'dashboard.admin.hr.index'],
            ['icon' => '🧾', 'label' => 'إدارة الفواتير', 'route' => 'dashboard.admin.finance.index'],
            ['icon' => '📢', 'label' => 'إدارة الإعلانات', 'route' => 'dashboard.admin.announcements.index'],
        ] as $action)
            <a href="{{ route($action['route']) }}" class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-dashed border-gray-200 hover:border-noon-300 hover:bg-noon-50 transition-all group">
                <span class="text-2xl">{{ $action['icon'] }}</span>
                <span class="text-xs font-medium text-gray-600 group-hover:text-noon-700">{{ $action['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>
@endsection
