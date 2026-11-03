@extends('layouts.app')

@section('title', 'الأمان والتدقيق')
@section('page-title', 'الأدوار وسجل التدقيق')

@section('content')
<section class="bg-white rounded-2xl border border-gray-100 p-5 mb-5">
    <h3 class="font-bold text-gray-800 mb-4">حسابات المستخدمين والصلاحيات</h3>
    <div class="space-y-3">
        @foreach($users as $user)
            <form method="POST" action="{{ route('dashboard.admin.security.users.update', $user) }}" class="grid grid-cols-1 sm:grid-cols-[1fr_180px_150px_auto] gap-3 items-center border-b border-gray-100 pb-3">
                @csrf
                @method('PUT')
                <div class="min-w-0"><p class="truncate text-sm font-medium">{{ $user->name }}</p><p class="truncate text-xs text-gray-500">{{ $user->email }} · {{ $user->roles->pluck('name')->join(', ') }}</p></div>
                <select name="role" required @disabled($user->id === $currentUserId) class="rounded-lg border-gray-200 text-sm">
                    @foreach($roles as $value => $label)<option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>@endforeach
                </select>
                <select name="status" required @disabled($user->id === $currentUserId) class="rounded-lg border-gray-200 text-sm">
                    @foreach(['active' => 'نشط', 'inactive' => 'غير نشط', 'suspended' => 'موقوف'] as $value => $label)<option value="{{ $value }}" @selected($user->status === $value)>{{ $label }}</option>@endforeach
                </select>
                <button @disabled($user->id === $currentUserId) class="rounded-lg border border-gray-200 px-3 py-2 text-xs disabled:opacity-50">حفظ</button>
            </form>
        @endforeach
    </div>
    @if($users->hasPages())<div class="mt-4">{{ $users->appends(request()->except('users_page'))->links() }}</div>@endif
</section>

<section class="bg-white rounded-2xl border border-gray-100 p-5">
    <h3 class="font-bold text-gray-800 mb-4">سجل التدقيق</h3>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-right text-sm">
            <thead class="bg-gray-50 text-gray-500"><tr><th class="p-3">العملية</th><th class="p-3">المستخدم</th><th class="p-3">العنصر</th><th class="p-3">عنوان IP</th><th class="p-3">التاريخ</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($auditLogs as $log)
                    <tr><td class="p-3 font-medium">{{ $log->action }}</td><td class="p-3">{{ $log->user?->name ?? 'حساب محذوف' }}</td><td class="p-3">{{ $log->model_type ? class_basename($log->model_type).' #'.$log->model_id : '—' }}</td><td class="p-3" dir="ltr">{{ $log->ip_address ?? '—' }}</td><td class="p-3">{{ $log->created_at?->format('Y/m/d H:i:s') }}</td></tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-gray-500">لا توجد أحداث مسجلة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($auditLogs->hasPages())<div class="mt-4">{{ $auditLogs->appends(request()->except('logs_page'))->links() }}</div>@endif
</section>
@endsection
