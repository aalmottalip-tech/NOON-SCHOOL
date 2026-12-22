@extends('layouts.app')

@section('title', 'الإعلانات المدرسية')
@section('page-title', 'التعاميم والإعلانات')

@section('content')
@can('announcements.publish')
<section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
    <h3 class="font-bold text-gray-800 mb-4">إنشاء تعميم</h3>
    <form method="POST" action="{{ route('dashboard.admin.announcements.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
        @csrf
        <input name="title" required maxlength="255" placeholder="عنوان التعميم" class="rounded-xl border-gray-200 text-sm">
        <select name="audience" required class="rounded-xl border-gray-200 text-sm">
            <option value="all">جميع المستخدمين</option><option value="role_based">حسب الدور</option><option value="grade_based">حسب الصف</option><option value="section_based">حسب الشعبة</option>
        </select>
        <select name="roles[]" multiple size="4" class="rounded-xl border-gray-200 text-sm">
            @foreach($roles as $role => $label)<option value="{{ $role }}">{{ $label }}</option>@endforeach
        </select>
        <div class="space-y-3">
            <select name="academic_grade_id" class="w-full rounded-xl border-gray-200 text-sm"><option value="">استهداف صف محدد</option>@foreach($grades as $grade)<option value="{{ $grade->id }}">{{ $grade->name }}</option>@endforeach</select>
            <select name="academic_section_id" class="w-full rounded-xl border-gray-200 text-sm"><option value="">استهداف شعبة محددة</option>@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->grade->name }} — {{ $section->name }}</option>@endforeach</select>
        </div>
        <textarea name="body" required maxlength="10000" rows="5" placeholder="نص التعميم" class="rounded-xl border-gray-200 text-sm md:col-span-2"></textarea>
        <label class="text-sm text-gray-600">تاريخ انتهاء الصلاحية (اختياري)<input type="datetime-local" name="expires_at" class="mt-1.5 block w-full rounded-xl border-gray-200 text-sm"></label>
        <button class="self-end rounded-xl bg-noon-700 px-5 py-2.5 text-sm text-white">حفظ كمسودة</button>
    </form>
</section>
@endcan

<section class="space-y-3">
    @forelse($announcements as $announcement)
        <article class="bg-white rounded-2xl border border-gray-100 p-5">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2"><h3 class="font-bold text-gray-800">{{ $announcement->title }}</h3><span class="rounded-full px-2.5 py-1 text-xs {{ $announcement->published_at ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">{{ $announcement->published_at ? 'منشور' : 'مسودة' }}</span></div>
                    <p class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $announcement->body }}</p>
                    <p class="mt-2 text-xs text-gray-500">الجمهور: {{ ['all' => 'الجميع', 'role_based' => 'حسب الدور', 'grade_based' => 'حسب الصف', 'section_based' => 'حسب الشعبة'][$announcement->audience] }} · {{ $announcement->created_at->format('Y/m/d H:i') }} {{ $announcement->expires_at ? '· ينتهي '.$announcement->expires_at->format('Y/m/d H:i') : '' }}</p>
                </div>
                @if(!$announcement->published_at && auth()->user()->can('announcements.publish'))
                    <form method="POST" action="{{ route('dashboard.admin.announcements.publish', $announcement) }}">@csrf @method('PUT')<button class="rounded-xl bg-green-700 px-4 py-2 text-xs text-white">نشر وإرسال الإشعار</button></form>
                @endif
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا توجد تعاميم.</div>
    @endforelse
    @if($announcements->hasPages())<div class="rounded-xl bg-white p-4">{{ $announcements->links() }}</div>@endif
</section>
@endsection
