@extends('layouts.app')

@section('title', 'الإشعارات')
@section('page-title', 'الإعلانات والإشعارات')

@section('content')
<div class="mb-4 flex justify-end">
    <a href="{{ route('notifications.preferences') }}" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm text-gray-700">تفضيلات الإشعارات</a>
</div>
<section class="space-y-3">
    @forelse($notifications as $notification)
        <article class="rounded-2xl border {{ $notification->read_at ? 'border-gray-100 bg-white' : 'border-noon-200 bg-noon-50' }} p-5">
            <div class="flex items-start justify-between gap-3">
                <div><h3 class="font-bold text-gray-800">{{ $notification->data['title'] ?? 'إعلان مدرسي' }}</h3><p class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $notification->data['body'] ?? '' }}</p><p class="mt-2 text-xs text-gray-500">{{ $notification->created_at->format('Y/m/d H:i') }}</p></div>
                @if(!$notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf @method('PUT')<button class="whitespace-nowrap rounded-lg border border-gray-200 px-3 py-2 text-xs">تمت القراءة</button></form>
                @endif
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center text-gray-500">لا توجد إشعارات حالياً.</div>
    @endforelse
    @if($notifications->hasPages())<div class="rounded-xl bg-white p-4">{{ $notifications->links() }}</div>@endif
</section>
@endsection
