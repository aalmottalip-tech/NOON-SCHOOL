@extends('layouts.app')

@section('title', 'تفضيلات الإشعارات')
@section('page-title', 'تفضيلات الإشعارات')

@section('content')
<form method="POST" action="{{ route('notifications.preferences.update') }}" class="max-w-4xl rounded-2xl border border-gray-100 bg-white p-5">
    @csrf
    @method('PUT')
    <p class="mb-5 text-sm text-gray-500">حدد قنوات الإشعارات التي ترغب باستلامها. قنوات البريد والرسائل والدفع الفوري تُحفظ كتفضيلات وسيجري تفعيل التسليم عند ربط مزوديها.</p>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[600px] text-right text-sm">
            <thead class="bg-gray-50 text-gray-500"><tr><th class="p-3">نوع الإشعار</th>@foreach($channels as $channel)<th class="p-3">{{ $channelLabels[$channel] }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($notificationTypes as $type => $label)
                    <tr><th class="p-3 font-medium text-gray-700">{{ $label }}</th>
                        @foreach($channels as $channel)
                            @php $enabled = $preferences->get($type)?->get($channel)?->is_enabled ?? true; @endphp
                            <td class="p-3 text-center"><input type="hidden" name="preferences[{{ $type }}][{{ $channel }}]" value="0"><input type="checkbox" name="preferences[{{ $type }}][{{ $channel }}]" value="1" @checked($enabled) aria-label="{{ $label }} — {{ $channelLabels[$channel] }}"></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-5 flex justify-end"><button class="rounded-xl bg-noon-700 px-5 py-2.5 text-sm text-white">حفظ التفضيلات</button></div>
</form>
@endsection
