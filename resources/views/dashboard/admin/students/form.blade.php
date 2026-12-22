@extends('layouts.app')

@php
    $editing = $student !== null;
@endphp

@section('title', $editing ? 'تعديل بيانات الطالب' : 'تسجيل طالب')
@section('page-title', $editing ? 'تعديل بيانات الطالب' : 'تسجيل طالب جديد')
@section('breadcrumb')
    <a href="{{ route('dashboard.admin.students.index') }}" class="hover:text-noon-700">إدارة الطلاب</a>
    <span class="mx-1">/</span>
    <span>{{ $editing ? 'تعديل البيانات' : 'تسجيل جديد' }}</span>
@endsection

@section('content')
<form method="POST" action="{{ $editing ? route('dashboard.admin.students.update', $student) : route('dashboard.admin.students.store') }}" class="max-w-4xl">
    @csrf
    @if($editing)
        @method('PUT')
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-5">
        <h3 class="font-bold text-gray-800 mb-5">بيانات الحساب</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <label class="block">
                <span class="text-sm font-medium text-gray-700">اسم الطالب</span>
                <input name="name" value="{{ old('name', $student?->name) }}" required maxlength="255" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                @error('name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium text-gray-700">البريد الإلكتروني</span>
                <input type="email" name="email" value="{{ old('email', $student?->email) }}" required maxlength="255" dir="ltr" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                @error('email') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium text-gray-700">رقم الجوال</span>
                <input type="tel" name="phone" value="{{ old('phone', $student?->phone) }}" maxlength="30" dir="ltr" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                @error('phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium text-gray-700">كلمة المرور {{ $editing ? '(اتركها فارغة دون تغيير)' : '' }}</span>
                <input type="password" name="password" {{ $editing ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                @error('password') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium text-gray-700">تأكيد كلمة المرور</span>
                <input type="password" name="password_confirmation" {{ $editing ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
            </label>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-5">
        <h3 class="font-bold text-gray-800 mb-5">القيد الدراسي</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <label class="block">
                <span class="text-sm font-medium text-gray-700">الصف والشعبة</span>
                <select name="section_id" required class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                    <option value="">اختر الشعبة</option>
                    @foreach($sections as $section)
                        @php
                            $isSelectedSection = (string) old('section_id', $enrollment?->academic_section_id) === (string) $section->id;
                            $isFull = $section->active_enrollments_count >= $section->capacity;
                        @endphp
                        <option value="{{ $section->id }}" @selected($isSelectedSection) @disabled($isFull && !$isSelectedSection)>
                            {{ $section->grade->name }} — {{ $section->name }} ({{ $section->active_enrollments_count }}/{{ $section->capacity }})
                        </option>
                    @endforeach
                </select>
                @error('section_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium text-gray-700">تاريخ القيد</span>
                <input type="date" name="enrollment_date" value="{{ old('enrollment_date', $enrollment?->enrollment_date?->format('Y-m-d') ?? now()->toDateString()) }}" required class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                @error('enrollment_date') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
        @if($editing && $enrollment)
            <p class="mt-3 text-xs text-gray-500">السنة الدراسية الحالية: {{ $enrollment->academic_year }}. لتغيير السنة، يُنشأ قيد مستقل من وحدة الترقية والنقل.</p>
        @endif
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-5">
        <h3 class="font-bold text-gray-800 mb-2">أولياء الأمور</h3>
        <p class="text-xs text-gray-500 mb-4">يمكن اختيار أكثر من ولي أمر مسجل مسبقاً، أو إنشاء حساب جديد من النموذج أدناه.</p>
        <select name="guardian_ids[]" multiple size="5" class="w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
            @foreach($guardians as $guardian)
                <option value="{{ $guardian->id }}" @selected(in_array($guardian->id, old('guardian_ids', $selectedGuardianIds)))>
                    {{ $guardian->name }} — {{ $guardian->email }}
                </option>
            @endforeach
        </select>
        @error('guardian_ids') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        @error('guardian_ids.*') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
    </div>

    @if(!$editing)
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-5">
            <h3 class="font-bold text-gray-800 mb-2">إنشاء حساب ولي أمر جديد</h3>
            <p class="text-xs text-gray-500 mb-5">هذا القسم اختياري. عند تعبئته يُنشأ حساب نشط ويُربط بالطالب تلقائياً.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">اسم ولي الأمر</span>
                    <input name="new_guardian[name]" value="{{ old('new_guardian.name') }}" maxlength="255" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                    @error('new_guardian.name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">البريد الإلكتروني</span>
                    <input type="email" name="new_guardian[email]" value="{{ old('new_guardian.email') }}" maxlength="255" dir="ltr" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                    @error('new_guardian.email') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">رقم الجوال</span>
                    <input type="tel" name="new_guardian[phone]" value="{{ old('new_guardian.phone') }}" maxlength="30" dir="ltr" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                    @error('new_guardian.phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">كلمة المرور</span>
                    <input type="password" name="new_guardian[password]" minlength="8" autocomplete="new-password" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                    @error('new_guardian.password') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">تأكيد كلمة المرور</span>
                    <input type="password" name="new_guardian[password_confirmation]" minlength="8" autocomplete="new-password" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-noon-500 focus:ring-noon-500">
                    @error('new_guardian.password_confirmation') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>
        </div>
    @endif

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
        <a href="{{ route('dashboard.admin.students.index') }}" class="text-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm text-gray-700 hover:bg-gray-50">إلغاء</a>
        <button type="submit" class="rounded-xl bg-noon-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-noon-800">
            {{ $editing ? 'حفظ التعديلات' : 'تسجيل الطالب' }}
        </button>
    </div>
</form>
@endsection
