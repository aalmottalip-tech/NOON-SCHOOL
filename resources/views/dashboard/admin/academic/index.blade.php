@extends('layouts.app')

@section('title', 'الهيكل الأكاديمي')
@section('page-title', 'إدارة الهيكل الأكاديمي')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">إضافة صف دراسي</h3>
        <form method="POST" action="{{ route('dashboard.admin.academic.grades.store') }}" class="space-y-3">
            @csrf
            <input name="name" required maxlength="255" placeholder="اسم الصف" class="w-full rounded-xl border-gray-200 text-sm">
            <input name="level" type="number" min="1" max="20" required placeholder="المستوى" class="w-full rounded-xl border-gray-200 text-sm">
            <textarea name="description" rows="2" placeholder="الوصف (اختياري)" class="w-full rounded-xl border-gray-200 text-sm"></textarea>
            <button class="w-full rounded-xl bg-noon-700 py-2 text-sm text-white">حفظ الصف</button>
        </form>
    </section>

    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">إضافة شعبة</h3>
        <form method="POST" action="{{ route('dashboard.admin.academic.sections.store') }}" class="space-y-3">
            @csrf
            <select name="academic_grade_id" required class="w-full rounded-xl border-gray-200 text-sm">
                <option value="">اختر الصف</option>
                @foreach($gradesForForms as $grade)
                    <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                @endforeach
            </select>
            <input name="name" required maxlength="255" placeholder="اسم الشعبة" class="w-full rounded-xl border-gray-200 text-sm">
            <div class="grid grid-cols-2 gap-3">
                <input name="capacity" type="number" min="1" max="500" required placeholder="السعة" class="w-full rounded-xl border-gray-200 text-sm">
                <input name="academic_year" required pattern="\d{4}-\d{4}" value="2026-2027" aria-label="السنة الدراسية" class="w-full rounded-xl border-gray-200 text-sm">
            </div>
            <button class="w-full rounded-xl bg-noon-700 py-2 text-sm text-white">حفظ الشعبة</button>
        </form>
    </section>

    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">إضافة مادة دراسية</h3>
        <form method="POST" action="{{ route('dashboard.admin.academic.subjects.store') }}" class="space-y-3">
            @csrf
            <select name="academic_grade_id" required class="w-full rounded-xl border-gray-200 text-sm">
                <option value="">اختر الصف</option>
                @foreach($gradesForForms as $grade)
                    <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                @endforeach
            </select>
            <div class="grid grid-cols-2 gap-3">
                <input name="name" required maxlength="255" placeholder="اسم المادة" class="w-full rounded-xl border-gray-200 text-sm">
                <input name="code" required maxlength="50" placeholder="رمز المادة" dir="ltr" class="w-full rounded-xl border-gray-200 text-sm">
            </div>
            <input name="max_weekly_periods" type="number" min="1" max="50" value="5" required aria-label="الحصص الأسبوعية" class="w-full rounded-xl border-gray-200 text-sm">
            <button class="w-full rounded-xl bg-noon-700 py-2 text-sm text-white">حفظ المادة</button>
        </form>
    </section>
</div>

<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">إسناد مادة لمعلم وشعبة</h3>
    <form method="POST" action="{{ route('dashboard.admin.academic.assignments.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
        @csrf
        <select name="academic_section_id" required class="rounded-xl border-gray-200 text-sm">
            <option value="">اختر الشعبة</option>
            @foreach($sections as $section)
                <option value="{{ $section->id }}">{{ $section->grade->name }} — {{ $section->name }} ({{ $section->academic_year }})</option>
            @endforeach
        </select>
        <select name="academic_subject_id" required class="rounded-xl border-gray-200 text-sm">
            <option value="">اختر المادة</option>
            @foreach($subjects as $subject)
                <option value="{{ $subject->id }}">{{ $subject->grade->name }} — {{ $subject->name }}</option>
            @endforeach
        </select>
        <select name="hr_employee_id" required class="rounded-xl border-gray-200 text-sm">
            <option value="">اختر المعلم</option>
            @foreach($teachers as $teacher)
                <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
            @endforeach
        </select>
        <button class="rounded-xl bg-noon-700 py-2 text-sm text-white">إسناد المادة</button>
    </form>
</section>

<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">الصفوف الدراسية</h3>
    <div class="space-y-3">
        @foreach($grades as $grade)
            <form method="POST" action="{{ route('dashboard.admin.academic.grades.update', $grade) }}" class="grid grid-cols-1 md:grid-cols-[1fr_100px_2fr_auto_auto] gap-3 items-center border-b border-gray-100 pb-3">
                @csrf
                @method('PUT')
                <input name="name" value="{{ $grade->name }}" required class="rounded-lg border-gray-200 text-sm">
                <input name="level" type="number" value="{{ $grade->level }}" min="1" max="20" required class="rounded-lg border-gray-200 text-sm">
                <input name="description" value="{{ $grade->description }}" class="rounded-lg border-gray-200 text-sm" placeholder="الوصف">
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex items-center gap-2 text-xs"><input type="checkbox" name="is_active" value="1" @checked($grade->is_active)> نشط</label>
                <button class="rounded-lg border border-gray-200 px-3 py-2 text-xs">تحديث</button>
            </form>
        @endforeach
    </div>
</section>

<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">الشعب الدراسية</h3>
    <div class="space-y-3">
        @foreach($sections as $section)
            <form method="POST" action="{{ route('dashboard.admin.academic.sections.update', $section) }}" class="grid grid-cols-1 md:grid-cols-[1fr_1fr_100px_130px_auto_auto] gap-3 items-center border-b border-gray-100 pb-3">
                @csrf
                @method('PUT')
                <select name="academic_grade_id" required class="rounded-lg border-gray-200 text-sm">
                    @foreach($gradesForForms as $grade)
                        <option value="{{ $grade->id }}" @selected($section->academic_grade_id === $grade->id)>{{ $grade->name }}</option>
                    @endforeach
                </select>
                <input name="name" value="{{ $section->name }}" required class="rounded-lg border-gray-200 text-sm">
                <input name="capacity" type="number" min="1" value="{{ $section->capacity }}" required class="rounded-lg border-gray-200 text-sm">
                <input name="academic_year" value="{{ $section->academic_year }}" required pattern="\d{4}-\d{4}" class="rounded-lg border-gray-200 text-sm">
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex items-center gap-2 text-xs"><input type="checkbox" name="is_active" value="1" @checked($section->is_active)> نشط</label>
                <button class="rounded-lg border border-gray-200 px-3 py-2 text-xs">تحديث</button>
                <span class="text-xs text-gray-500">{{ $section->active_enrollments_count }}/{{ $section->capacity }} طالب</span>
            </form>
        @endforeach
    </div>
</section>

<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">المواد الدراسية</h3>
    <div class="space-y-3">
        @foreach($subjects as $subject)
            <form method="POST" action="{{ route('dashboard.admin.academic.subjects.update', $subject) }}" class="grid grid-cols-1 md:grid-cols-[1fr_1fr_100px_100px_auto] gap-3 items-center border-b border-gray-100 pb-3">
                @csrf
                @method('PUT')
                <select name="academic_grade_id" required class="rounded-lg border-gray-200 text-sm">
                    @foreach($gradesForForms as $grade)
                        <option value="{{ $grade->id }}" @selected($subject->academic_grade_id === $grade->id)>{{ $grade->name }}</option>
                    @endforeach
                </select>
                <input name="name" value="{{ $subject->name }}" required class="rounded-lg border-gray-200 text-sm">
                <input name="code" value="{{ $subject->code }}" required class="rounded-lg border-gray-200 text-sm" dir="ltr">
                <input name="max_weekly_periods" type="number" min="1" max="50" value="{{ $subject->max_weekly_periods }}" required class="rounded-lg border-gray-200 text-sm">
                <button class="rounded-lg border border-gray-200 px-3 py-2 text-xs">تحديث</button>
                <div class="md:col-span-5 text-xs text-gray-500">المعلمون: {{ $subject->teachers->pluck('full_name')->filter()->join('، ') ?: 'غير مسندة' }}</div>
            </form>
        @endforeach
    </div>
</section>
@endsection
