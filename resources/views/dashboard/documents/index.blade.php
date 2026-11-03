@extends('layouts.app')

@section('title', 'مكتبة الوثائق')
@section('page-title', 'مكتبة الوثائق والملفات')

@section('content')
@if(auth()->user()->isAdmin())
    <section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
        <h3 class="font-bold text-gray-800 mb-4">إضافة تصنيف</h3>
        <form method="POST" action="{{ route('dashboard.admin.documents.categories.store') }}" class="grid grid-cols-1 md:grid-cols-[1fr_2fr_auto] gap-3">
            @csrf
            <input name="name" required maxlength="255" placeholder="اسم التصنيف" class="rounded-xl border-gray-200 text-sm">
            <input name="description" maxlength="2000" placeholder="الوصف (اختياري)" class="rounded-xl border-gray-200 text-sm">
            <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm">حفظ التصنيف</button>
        </form>
    </section>
@endif

@can('create', App\Models\AcademicDocument::class)
    <section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
        <h3 class="font-bold text-gray-800 mb-1">رفع وثيقة</h3>
        <p class="mb-4 text-xs text-gray-500">الملفات تحفظ في تخزين خاص ولا يمكن الوصول إليها برابط عام. الحد الأقصى 10 ميغابايت، والأنواع المدعومة PDF والصور وملفات Office.</p>
        <form method="POST" action="{{ route('dashboard.documents.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @csrf
            <input name="title" required maxlength="255" placeholder="عنوان الوثيقة" class="rounded-xl border-gray-200 text-sm">
            <select name="document_category_id" required class="rounded-xl border-gray-200 text-sm"><option value="">التصنيف</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <select name="visibility" required class="rounded-xl border-gray-200 text-sm">
                @foreach($visibilities as $visibility)
                    @if(auth()->user()->isAdmin() || in_array($visibility, ['public', 'teachers_only'], true))
                        <option value="{{ $visibility }}">{{ ['public' => 'عام', 'admin_only' => 'الإدارة فقط', 'teachers_only' => 'المعلمون', 'students_only' => 'الطلاب', 'guardians_only' => 'أولياء الأمور', 'specific_users' => 'مستخدمون محددون'][$visibility] }}</option>
                    @endif
                @endforeach
            </select>
            @if(auth()->user()->isAdmin())
                <select name="student_enrollment_id" class="rounded-xl border-gray-200 text-sm"><option value="">وثيقة عامة</option>@foreach($enrollments as $enrollment)<option value="{{ $enrollment->id }}">{{ $enrollment->user->name }} · {{ $enrollment->academic_year }}</option>@endforeach</select>
                <select name="document_type" class="rounded-xl border-gray-200 text-sm"><option value="">نوع مستند الطالب</option><option value="birth_certificate">شهادة ميلاد</option><option value="passport">جواز سفر</option><option value="transfer_certificate">شهادة نقل</option><option value="national_id">هوية وطنية</option></select>
            @endif
            <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="rounded-xl border border-gray-200 p-2 text-sm">
            <textarea name="description" maxlength="2000" placeholder="الوصف (اختياري)" class="rounded-xl border-gray-200 text-sm md:col-span-2"></textarea>
            <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white">رفع الوثيقة</button>
        </form>
    </section>
@endcan

<section class="space-y-3">
    @forelse($documents as $document)
        <article class="bg-white rounded-2xl border border-gray-100 p-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-bold text-gray-800">{{ $document->title }}</h3>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs">{{ $document->category->name }}</span>
                        @if($document->is_archived)<span class="rounded-full bg-yellow-100 px-2.5 py-1 text-xs text-yellow-700">مؤرشفة</span>@endif
                    </div>
                    @if($document->description)<p class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ $document->description }}</p>@endif
                    <p class="mt-2 text-xs text-gray-500">{{ strtoupper($document->file_type) }} · {{ number_format($document->file_size / 1024, 1) }} KB · {{ $document->uploader?->name ?? '—' }} · {{ $document->created_at->format('Y/m/d') }}</p>
                    @foreach($document->studentDocuments as $studentDocument)
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                            <span>{{ $studentDocument->enrollment->user->name }} · {{ ['birth_certificate' => 'شهادة ميلاد', 'passport' => 'جواز سفر', 'transfer_certificate' => 'شهادة نقل', 'national_id' => 'هوية وطنية'][$studentDocument->document_type] }}</span>
                            <span class="rounded-full px-2 py-1 {{ $studentDocument->is_verified ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">{{ $studentDocument->is_verified ? 'موثق' : 'بانتظار التوثيق' }}</span>
                            @if(auth()->user()->isAdmin() && !$studentDocument->is_verified)
                                <form method="POST" action="{{ route('dashboard.admin.documents.student-documents.verify', $studentDocument) }}">@csrf @method('PUT')<input type="hidden" name="is_verified" value="1"><button class="text-noon-700">توثيق</button></form>
                            @endif
                        </div>
                    @endforeach
                </div>
                @can('download', $document)
                    <a href="{{ route('dashboard.documents.download', $document) }}" class="shrink-0 rounded-xl bg-noon-700 px-4 py-2 text-center text-sm text-white">تنزيل الملف</a>
                @endcan
            </div>

            @can('update', $document)
                @if(auth()->user()->isAdmin() && !$document->is_archived)
                    <div class="mt-4 flex flex-col md:flex-row gap-3 border-t border-gray-100 pt-4">
                        <form method="POST" action="{{ route('dashboard.admin.documents.share', $document) }}" class="grid flex-1 grid-cols-1 sm:grid-cols-4 gap-2">
                            @csrf
                            <select name="user_id" required class="rounded-lg border-gray-200 text-xs"><option value="">مشاركة مع مستخدم</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->email }}</option>@endforeach</select>
                            <select name="can_download" required class="rounded-lg border-gray-200 text-xs"><option value="1">السماح بالتنزيل</option><option value="0">عرض دون تنزيل</option></select>
                            <input type="datetime-local" name="expires_at" aria-label="انتهاء المشاركة (اختياري)" class="rounded-lg border-gray-200 text-xs">
                            <button class="rounded-lg border border-gray-200 px-3 py-2 text-xs">حفظ المشاركة</button>
                        </form>
                        <form method="POST" action="{{ route('dashboard.admin.documents.archive', $document) }}">@csrf @method('PUT')<button class="rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">أرشفة</button></form>
                    </div>
                    @if($document->shares->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-2">@foreach($document->shares as $share)<span class="rounded-lg bg-gray-50 px-3 py-1 text-xs text-gray-600">{{ $share->user->name }} · {{ $share->can_download ? 'تنزيل مسموح' : 'عرض فقط' }}{{ $share->expires_at ? ' · حتى '.$share->expires_at->format('Y/m/d H:i') : '' }}</span>@endforeach</div>
                    @endif
                @endif
            @endcan
        </article>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا توجد وثائق متاحة لحسابك.</div>
    @endforelse
    @if($documents->hasPages())<div class="rounded-xl bg-white p-4">{{ $documents->links() }}</div>@endif
</section>
@endsection
