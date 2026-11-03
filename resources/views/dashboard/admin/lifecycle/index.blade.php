@extends('layouts.app')

@section('title', 'الترقية والنقل')
@section('page-title', 'الترقية والنقل الطلابي')

@section('content')
<section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
    <h3 class="font-bold text-gray-800 mb-4">إنشاء معاملة ترقية أو نقل</h3>
    <form method="POST" action="{{ route('dashboard.admin.lifecycle.promotions.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @csrf
        <select name="student_enrollment_id" required class="rounded-xl border-gray-200 text-sm">
            <option value="">اختر الطالب وقيده الحالي</option>
            @foreach($enrollments as $enrollment)
                <option value="{{ $enrollment->id }}">{{ $enrollment->user->name }} — {{ $enrollment->section->grade->name }} / {{ $enrollment->section->name }}</option>
            @endforeach
        </select>
        <select name="promotion_type" required class="rounded-xl border-gray-200 text-sm">
            <option value="promotion">ترقية</option><option value="repetition">إعادة الصف</option><option value="transfer_internal">نقل داخلي</option><option value="transfer_external">نقل خارجي</option><option value="withdrawal">انسحاب</option>
        </select>
        <select name="to_academic_section_id" class="rounded-xl border-gray-200 text-sm">
            <option value="">اختر شعبة مستهدفة عند الحاجة</option>
            @foreach($sections as $section)
                <option value="{{ $section->id }}">{{ $section->grade->name }} — {{ $section->name }} · {{ $section->academic_year }} ({{ $section->active_enrollments_count }}/{{ $section->capacity }})</option>
            @endforeach
        </select>
        <input name="to_academic_year" required pattern="\d{4}-\d{4}" value="2027-2028" aria-label="السنة الدراسية المستهدفة" class="rounded-xl border-gray-200 text-sm">
        <input name="effective_date" type="date" required aria-label="تاريخ السريان" class="rounded-xl border-gray-200 text-sm">
        <input name="reason" maxlength="2000" placeholder="السبب (اختياري)" class="rounded-xl border-gray-200 text-sm">
        <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white md:col-span-3">إرسال للمراجعة</button>
    </form>
</section>

<section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
    <h3 class="font-bold text-gray-800 mb-4">معاملات الترقية والنقل</h3>
    <div class="space-y-3">
        @forelse($promotions as $promotion)
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-gray-100 pb-3">
                <div>
                    <p class="font-medium text-sm">{{ $promotion->enrollment->user->name }} · {{ ['promotion' => 'ترقية', 'repetition' => 'إعادة', 'transfer_internal' => 'نقل داخلي', 'transfer_external' => 'نقل خارجي', 'withdrawal' => 'انسحاب'][$promotion->promotion_type] }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $promotion->fromSection->grade->name }} — {{ $promotion->fromSection->name }} ({{ $promotion->from_academic_year }}) → {{ $promotion->toSection?->grade?->name }} {{ $promotion->toSection?->name }} ({{ $promotion->to_academic_year }})</p>
                    @if($promotion->reason)<p class="text-xs text-gray-500 mt-1">{{ $promotion->reason }}</p>@endif
                </div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs">{{ ['pending' => 'قيد المراجعة', 'approved' => 'معتمد', 'rejected' => 'مرفوض'][$promotion->status] }}</span>
                    @if($promotion->status === 'pending')
                        <form method="POST" action="{{ route('dashboard.admin.lifecycle.promotions.review', $promotion) }}" class="flex gap-2">@csrf @method('PUT')<button name="status" value="approved" class="rounded-lg bg-green-700 px-3 py-2 text-xs text-white">اعتماد</button><button name="status" value="rejected" class="rounded-lg bg-red-700 px-3 py-2 text-xs text-white">رفض</button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">لا توجد معاملات.</p>
        @endforelse
    </div>
    @if($promotions->hasPages())<div class="mt-4">{{ $promotions->links() }}</div>@endif
</section>

<section class="bg-white rounded-2xl border border-gray-100 p-5">
    <h3 class="font-bold text-gray-800 mb-4">طلبات النقل الخارجي والوارد</h3>
    <div class="space-y-3">
        @forelse($transfers as $transfer)
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-gray-100 pb-3">
                <div><p class="font-medium text-sm">{{ $transfer->enrollment->user->name }} · {{ $transfer->direction === 'out' ? 'صادر إلى' : 'وارد من' }} {{ $transfer->school_name }}</p><p class="text-xs text-gray-500 mt-1">{{ $transfer->reason }}</p><p class="text-xs text-gray-500">الحالة: {{ ['pending' => 'قيد المراجعة', 'approved' => 'مقبول', 'rejected' => 'مرفوض'][$transfer->status] }} {{ $transfer->review_notes }}</p></div>
                @if($transfer->status === 'pending')
                    <form method="POST" action="{{ route('dashboard.admin.lifecycle.transfers.review', $transfer) }}" class="flex flex-wrap gap-2">@csrf @method('PUT')<input name="review_notes" maxlength="2000" placeholder="ملاحظة" class="rounded-lg border-gray-200 text-xs"><button name="status" value="approved" class="rounded-lg bg-green-700 px-3 py-2 text-xs text-white">موافقة</button><button name="status" value="rejected" class="rounded-lg bg-red-700 px-3 py-2 text-xs text-white">رفض</button></form>
                @endif
            </div>
        @empty
            <p class="text-sm text-gray-500">لا توجد طلبات نقل.</p>
        @endforelse
    </div>
    @if($transfers->hasPages())<div class="mt-4">{{ $transfers->links() }}</div>@endif
</section>
@endsection
