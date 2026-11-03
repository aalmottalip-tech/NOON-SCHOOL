@extends('layouts.app')

@section('title', 'قائمة الطلاب')
@section('page-title', 'إدارة الطلاب')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <p class="text-sm text-gray-500">إدارة حسابات الطلاب وقيودهم الدراسية.</p>
    </div>
    <a href="{{ route('dashboard.admin.students.create') }}" class="inline-flex items-center justify-center gap-2 bg-noon-700 hover:bg-noon-800 text-white px-4 py-2.5 rounded-xl text-sm font-medium">
        <span>＋</span>
        <span>تسجيل طالب</span>
    </a>
</div>

<form method="GET" action="{{ route('dashboard.admin.students.index') }}" class="bg-white rounded-2xl border border-gray-100 p-4 mb-4 flex flex-col sm:flex-row gap-3">
    <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="ابحث بالاسم أو البريد أو رقم الجوال"
        class="flex-1 rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500"
    >
    <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-5 py-2 rounded-xl text-sm">بحث</button>
    @if($search !== '')
        <a href="{{ route('dashboard.admin.students.index') }}" class="text-gray-500 hover:text-gray-800 px-3 py-2 text-sm text-center">مسح البحث</a>
    @endif
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-right">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="px-5 py-3 font-semibold">الطالب</th>
                    <th class="px-5 py-3 font-semibold">رقم الجوال</th>
                    <th class="px-5 py-3 font-semibold">الصف والشعبة</th>
                    <th class="px-5 py-3 font-semibold">السنة الدراسية</th>
                    <th class="px-5 py-3 font-semibold">الحالة</th>
                    <th class="px-5 py-3 font-semibold">الإجراء</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($students as $student)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-gray-800">{{ $student->name }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">{{ $student->email }}</div>
                        </td>
                        <td class="px-5 py-4 text-gray-600">{{ $student->phone ?: '—' }}</td>
                        <td class="px-5 py-4 text-gray-600">
                            @if($student->activeEnrollment)
                                {{ $student->activeEnrollment->section?->grade?->name }} — {{ $student->activeEnrollment->section?->name }}
                            @else
                                <span class="text-yellow-700">غير مسجل</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-gray-600">{{ $student->activeEnrollment?->academic_year ?? '—' }}</td>
                        <td class="px-5 py-4">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs {{ $student->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $student->status === 'active' ? 'نشط' : 'غير نشط' }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <a href="{{ route('dashboard.admin.students.edit', $student) }}" class="text-noon-700 hover:text-noon-900 font-medium">تعديل</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                            {{ $search !== '' ? 'لا توجد نتائج مطابقة للبحث.' : 'لا يوجد طلاب مسجلون بعد.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($students->hasPages())
        <div class="border-t border-gray-100 p-4">{{ $students->links() }}</div>
    @endif
</div>
@endsection
