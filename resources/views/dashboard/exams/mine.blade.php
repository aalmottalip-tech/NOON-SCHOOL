@extends('layouts.app')

@section('title', 'النتائج الدراسية')
@section('page-title', 'نتائج الاختبارات')

@section('content')
<section class="space-y-3">
    @forelse($results as $result)
        <article class="rounded-2xl border border-gray-100 bg-white p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="font-bold text-gray-800">{{ $result->exam->title }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ $result->enrollment->user->name }} · {{ $result->exam->subject->name }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $result->exam->exam_date->format('Y/m/d') }} · {{ $result->enrollment->section->name }}</p>
                </div>
                <div class="text-right">
                    <p class="text-xl font-bold text-noon-800">{{ number_format((float) $result->score_obtained, 2) }} <span class="text-sm font-normal text-gray-500">/ {{ number_format((float) $result->exam->max_score, 2) }}</span></p>
                    <p class="text-xs text-gray-500">التقدير {{ $result->grade_letter ?? '—' }} · {{ number_format($result->percentage, 2) }}%</p>
                </div>
            </div>
            @if($result->remarks)<p class="mt-3 rounded-xl bg-gray-50 p-3 text-sm text-gray-600">{{ $result->remarks }}</p>@endif
        </article>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا توجد نتائج منشورة لحسابك.</div>
    @endforelse
    @if($results->hasPages())<div class="rounded-xl bg-white p-4">{{ $results->links() }}</div>@endif
</section>
@endsection
