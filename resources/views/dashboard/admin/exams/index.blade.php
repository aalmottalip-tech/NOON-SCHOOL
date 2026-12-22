@extends('layouts.app')

@section('title', 'الاختبارات والدرجات')
@section('page-title', 'الاختبارات ورصد النتائج')

@section('content')
@if(auth()->user()->isAdmin() || auth()->user()->isTeacher())
<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    @can('exams.manage')
    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">إنشاء اختبار</h3>
        <form method="POST" action="{{ route(auth()->user()->isAdmin() ? 'dashboard.admin.exams.store' : 'dashboard.teacher.exams.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            <input name="title" required maxlength="255" placeholder="عنوان الاختبار" class="rounded-xl border-gray-200 text-sm sm:col-span-2">
            <select name="academic_grade_id" required class="rounded-xl border-gray-200 text-sm"><option value="">الصف</option>@foreach($grades as $grade)<option value="{{ $grade->id }}">{{ $grade->name }}</option>@endforeach</select>
            <select name="academic_section_id" required class="rounded-xl border-gray-200 text-sm"><option value="">الشعبة</option>@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->grade->name }} — {{ $section->name }}</option>@endforeach</select>
            <select name="academic_subject_id" required class="rounded-xl border-gray-200 text-sm"><option value="">المادة</option>@foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->grade->name }} — {{ $subject->name }}</option>@endforeach</select>
            @if(auth()->user()->isTeacher())
                <input type="hidden" name="hr_employee_id" value="{{ $teacherEmployeeId }}">
            @else
                <select name="hr_employee_id" required class="rounded-xl border-gray-200 text-sm"><option value="">المعلم المسند</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>@endforeach</select>
            @endif
            <select name="exam_type" required class="rounded-xl border-gray-200 text-sm">@foreach(['monthly' => 'شهري', 'midterm' => 'منتصف الفصل', 'final' => 'نهائي', 'quiz' => 'قصير', 'assignment' => 'واجب'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <input name="max_score" type="number" step="0.01" min="0.01" required value="100" placeholder="الدرجة النهائية" class="rounded-xl border-gray-200 text-sm">
            <input name="exam_date" type="date" required aria-label="تاريخ الاختبار" class="rounded-xl border-gray-200 text-sm">
            <input name="duration_minutes" type="number" min="1" max="600" value="60" required aria-label="المدة بالدقائق" class="rounded-xl border-gray-200 text-sm">
            <input name="academic_year" required pattern="\d{4}-\d{4}" value="2026-2027" aria-label="السنة الدراسية" class="rounded-xl border-gray-200 text-sm">
            <input name="semester" required maxlength="100" value="الفصل الأول" aria-label="الفصل الدراسي" class="rounded-xl border-gray-200 text-sm">
            <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white sm:col-span-2">حفظ كمسودة</button>
        </form>
    </section>
    @endcan

    @if(auth()->user()->isAdmin() && auth()->user()->can('exams.manage'))
    <section class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-bold text-gray-800 mb-4">إضافة سلم درجات</h3>
        <form method="POST" action="{{ route('dashboard.admin.exams.grade-scales.store') }}" class="grid grid-cols-2 gap-3">
            @csrf
            <select name="academic_grade_id" class="rounded-xl border-gray-200 text-sm"><option value="">سلم عام</option>@foreach($grades as $grade)<option value="{{ $grade->id }}">{{ $grade->name }}</option>@endforeach</select>
            <input name="grade_letter" required maxlength="5" placeholder="التقدير (A+)" class="rounded-xl border-gray-200 text-sm">
            <input name="min_score" type="number" step="0.01" min="0" max="100" required placeholder="أقل نسبة" class="rounded-xl border-gray-200 text-sm">
            <input name="max_score" type="number" step="0.01" min="0" max="100" required placeholder="أعلى نسبة" class="rounded-xl border-gray-200 text-sm">
            <input name="gpa_points" type="number" step="0.01" min="0" max="5" required placeholder="نقاط GPA" class="rounded-xl border-gray-200 text-sm">
            <input name="description" maxlength="255" placeholder="الوصف (اختياري)" class="rounded-xl border-gray-200 text-sm">
            <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm col-span-2">إضافة إلى السلم</button>
        </form>
        <div class="mt-4 flex flex-wrap gap-2">@forelse($gradeScales as $scale)<span class="rounded-lg bg-gray-50 px-3 py-1 text-xs">{{ $scale->grade?->name ?? 'عام' }} · {{ $scale->min_score }}–{{ $scale->max_score }}% · {{ $scale->grade_letter }} · GPA {{ $scale->gpa_points }}</span>@empty<p class="text-xs text-gray-500">لا يوجد سلم درجات.</p>@endforelse</div>
    </section>
    @endif
</div>

@if(auth()->user()->isAdmin() && auth()->user()->can('exams.manage'))
<section class="bg-white rounded-2xl border border-gray-100 p-5 mt-5">
    <h3 class="font-bold text-gray-800 mb-4">احتساب نتائج الفصل والترتيب</h3>
    <form method="POST" action="{{ route('dashboard.admin.exams.term-results.compute') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
        @csrf
        <select name="academic_section_id" required class="rounded-xl border-gray-200 text-sm"><option value="">الشعبة</option>@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->grade->name }} — {{ $section->name }}</option>@endforeach</select>
        <input name="academic_year" required pattern="\d{4}-\d{4}" value="2026-2027" aria-label="السنة الدراسية" class="rounded-xl border-gray-200 text-sm">
        <input name="semester" required maxlength="100" value="الفصل الأول" aria-label="الفصل الدراسي" class="rounded-xl border-gray-200 text-sm">
        <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white">احتساب النتائج المنشورة</button>
    </form>
</section>
@endif
@endif

<section class="space-y-4 mt-5">
    @forelse($exams as $exam)
        @php $resultsByEnrollment = $exam->results->keyBy('student_enrollment_id'); @endphp
        <article class="bg-white rounded-2xl border border-gray-100 p-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2"><h3 class="font-bold text-gray-800">{{ $exam->title }}</h3><span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs">{{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$exam->status] }}</span></div>
                    <p class="mt-1 text-xs text-gray-500">{{ $exam->grade->name }} — {{ $exam->section->name }} · {{ $exam->subject->name }} · {{ $exam->teacher->full_name }} · {{ $exam->exam_date->format('Y/m/d') }} · الدرجة {{ $exam->max_score }}</p>
                </div>
                @if(auth()->user()->isAdmin() && auth()->user()->can('exams.publish') && $exam->status !== 'published' && $exam->status !== 'archived')
                    <form method="POST" action="{{ route('dashboard.admin.exams.publish', $exam) }}">@csrf @method('PUT')<button class="rounded-xl bg-green-700 px-4 py-2 text-xs text-white">نشر الاختبار والدرجات</button></form>
                @endif
            </div>

            @if(auth()->user()->isTeacher() && auth()->user()->can('exams.manage') && $exam->status === 'draft')
                <div class="mt-4 flex flex-col gap-3 border-t border-gray-100 pt-4">
                    <details class="rounded-xl border border-gray-100 p-3">
                        <summary class="cursor-pointer text-sm font-semibold">تعديل بيانات المسودة</summary>
                        <form method="POST" action="{{ route('dashboard.teacher.exams.update', $exam) }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <input name="title" value="{{ $exam->title }}" required maxlength="255" placeholder="عنوان الاختبار" class="rounded-xl border-gray-200 text-sm">
                            <select name="exam_type" required class="rounded-xl border-gray-200 text-sm">@foreach(['monthly' => 'شهري', 'midterm' => 'منتصف الفصل', 'final' => 'نهائي', 'quiz' => 'قصير', 'assignment' => 'واجب'] as $value => $label)<option value="{{ $value }}" @selected($exam->exam_type === $value)>{{ $label }}</option>@endforeach</select>
                            <input name="max_score" type="number" step="0.01" min="0.01" max="10000" value="{{ $exam->max_score }}" required placeholder="الدرجة النهائية" class="rounded-xl border-gray-200 text-sm">
                            <input name="exam_date" type="date" value="{{ $exam->exam_date->toDateString() }}" required aria-label="تاريخ الاختبار" class="rounded-xl border-gray-200 text-sm">
                            <input name="duration_minutes" type="number" min="1" max="600" value="{{ $exam->duration_minutes }}" required aria-label="المدة بالدقائق" class="rounded-xl border-gray-200 text-sm">
                            <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white sm:col-span-2">حفظ التعديلات</button>
                        </form>
                    </details>
                    @if($exam->results->isEmpty())
                        <form method="POST" action="{{ route('dashboard.teacher.exams.destroy', $exam) }}" onsubmit="return confirm('هل تريد حذف مسودة الاختبار؟')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-xl border border-red-200 px-4 py-2 text-sm text-red-700">حذف المسودة</button>
                        </form>
                    @else
                        <p class="text-xs text-gray-500">لا يمكن حذف المسودة بعد رصد درجات لها.</p>
                    @endif
                </div>
            @endif

            <div class="mt-3 flex flex-wrap gap-2">@forelse($exam->questions as $question)<span class="rounded-lg bg-gray-50 px-3 py-1.5 text-xs">{{ $question->question_type }} · {{ $question->score }} درجة · {{ \Illuminate\Support\Str::limit($question->question_text, 80) }}</span>@empty<span class="text-xs text-gray-500">لا توجد أسئلة مضافة.</span>@endforelse</div>

            @if(auth()->user()->can('exams.manage') && $exam->status === 'draft')
                <form method="POST" action="{{ route(auth()->user()->isAdmin() ? 'dashboard.admin.exams.questions.store' : 'dashboard.teacher.exams.questions.store', $exam) }}" class="mt-4 grid grid-cols-1 md:grid-cols-5 gap-2 border-t border-gray-100 pt-4">
                    @csrf
                    <textarea name="question_text" required maxlength="10000" placeholder="نص السؤال" class="rounded-lg border-gray-200 text-sm md:col-span-2"></textarea>
                    <select name="question_type" required class="rounded-lg border-gray-200 text-sm">@foreach(['mcq' => 'اختيار من متعدد', 'true_false' => 'صح أو خطأ', 'essay' => 'مقالي', 'short_answer' => 'إجابة قصيرة'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                    <input name="options[]" placeholder="خيار 1 (للاختيار)" class="rounded-lg border-gray-200 text-sm">
                    <input name="options[]" placeholder="خيار 2 (للاختيار)" class="rounded-lg border-gray-200 text-sm">
                    <input name="correct_answer" maxlength="2000" placeholder="الإجابة الصحيحة" class="rounded-lg border-gray-200 text-sm">
                    <input name="score" type="number" step="0.01" min="0.01" max="{{ $exam->max_score }}" required placeholder="الدرجة" class="rounded-lg border-gray-200 text-sm">
                    <button class="rounded-lg border border-gray-200 px-3 py-2 text-sm md:col-span-3">إضافة السؤال</button>
                </form>
            @endif

            @if(auth()->user()->can('exams.grade') && $exam->status !== 'archived')
                <form method="POST" action="{{ route(auth()->user()->isAdmin() ? 'dashboard.admin.exams.results.store' : 'dashboard.teacher.exams.results.store', $exam) }}" class="mt-4 border-t border-gray-100 pt-4">
                    @csrf
                    <h4 class="mb-3 text-sm font-semibold">رصد درجات طلاب الشعبة</h4>
                    <div class="space-y-2">
                        @forelse($exam->section->enrollments->where('status', 'active')->where('academic_year', $exam->academic_year) as $enrollment)
                            @php $result = $resultsByEnrollment->get($enrollment->id); @endphp
                            <div class="grid grid-cols-1 sm:grid-cols-[1fr_150px_1fr] gap-2 items-center">
                                <span class="text-sm">{{ $enrollment->user->name }}</span>
                                <input name="results[{{ $enrollment->id }}][score_obtained]" type="number" step="0.01" min="0" max="{{ $exam->max_score }}" value="{{ $result?->score_obtained }}" required placeholder="الدرجة" class="rounded-lg border-gray-200 text-sm">
                                <input name="results[{{ $enrollment->id }}][remarks]" value="{{ $result?->remarks }}" maxlength="2000" placeholder="ملاحظات" class="rounded-lg border-gray-200 text-sm">
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">لا يوجد طلاب بقيد فعال.</p>
                        @endforelse
                    </div>
                    @if($exam->section->enrollments->where('status', 'active')->isNotEmpty())
                        <div class="mt-3 flex justify-end"><button class="rounded-lg bg-noon-700 px-4 py-2 text-sm text-white">حفظ الدرجات</button></div>
                    @endif
                </form>
            @endif
        </article>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا توجد اختبارات.</div>
    @endforelse
    @if($exams->hasPages())<div class="bg-white rounded-xl p-4">{{ $exams->links() }}</div>@endif
</section>
@endsection
