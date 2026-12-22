@extends('layouts.app')

@section('title', 'الأمان والتدقيق')
@section('page-title', 'الأدوار وسجل التدقيق')

@section('content')
<div class="mb-5 flex justify-end">
    @can('security.permissions.manage')
        <a href="{{ route('dashboard.admin.security.permissions') }}" class="rounded-xl bg-noon-700 px-4 py-2 text-sm text-white">إدارة الأدوار والصلاحيات</a>
    @endcan
</div>

<section class="mb-5 rounded-2xl border border-gray-100 bg-white p-5">
    <h3 class="mb-4 font-bold text-gray-800">حسابات المدرسة</h3>
    <div class="space-y-3">
        @foreach($users as $user)
            <form method="POST" action="{{ route('dashboard.admin.security.users.update', $user) }}" class="grid grid-cols-1 items-center gap-3 border-b border-gray-100 pb-3 sm:grid-cols-[1fr_180px_150px_auto]">
                @csrf
                @method('PUT')
                <div class="min-w-0"><p class="truncate text-sm font-medium">{{ $user->name }}</p><p class="truncate text-xs text-gray-500">{{ $user->email }} · {{ $user->roles->pluck('name')->join(', ') }}</p></div>
                <select name="role" required @disabled($user->id === $currentActorId) class="rounded-lg border-gray-200 text-sm">
                    @foreach($roles as $value => $label)<option value="{{ $value }}" @selected($user->schoolRole() === $value)>{{ $label }}</option>@endforeach
                </select>
                <select name="status" required @disabled($user->id === $currentActorId) class="rounded-lg border-gray-200 text-sm">
                    @foreach(['active' => 'نشط', 'inactive' => 'غير نشط', 'suspended' => 'موقوف'] as $value => $label)<option value="{{ $value }}" @selected($user->status === $value)>{{ $label }}</option>@endforeach
                </select>
                <button @disabled($user->id === $currentActorId) class="rounded-lg border border-gray-200 px-3 py-2 text-xs disabled:opacity-50">حفظ</button>
            </form>
        @endforeach
    </div>
    @if($users->hasPages())<div class="mt-4">{{ $users->appends(request()->except('users_page'))->links() }}</div>@endif
</section>

@if(auth()->user()->isSuperAdmin())
    <section class="mb-5 space-y-4 rounded-2xl border border-gray-100 bg-white p-5">
        <div>
            <h3 class="font-bold text-gray-800">حسابات المديرين</h3>
            <p class="mt-1 text-sm text-gray-500">هذه الحسابات مخزنة في جدول وحارس مستقلين عن حسابات المدرسة.</p>
        </div>

        <form method="POST" action="{{ route('dashboard.admin.security.admins.store') }}" class="grid grid-cols-1 gap-3 border-b border-gray-100 pb-5 sm:grid-cols-2">
            @csrf
            <input name="name" required maxlength="255" placeholder="اسم المدير" class="rounded-xl border-gray-200 text-sm">
            <input name="email" type="email" required placeholder="البريد الإلكتروني" class="rounded-xl border-gray-200 text-sm">
            <input name="phone" type="tel" placeholder="رقم الهاتف" class="rounded-xl border-gray-200 text-sm">
            <select name="status" required class="rounded-xl border-gray-200 text-sm">
                <option value="active">نشط</option>
                <option value="inactive">غير نشط</option>
                <option value="suspended">موقوف</option>
            </select>
            <input name="password" type="password" required minlength="12" placeholder="كلمة مرور (12 حرفاً على الأقل)" class="rounded-xl border-gray-200 text-sm">
            <input name="password_confirmation" type="password" required minlength="12" placeholder="تأكيد كلمة المرور" class="rounded-xl border-gray-200 text-sm">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="super_admin" value="1" class="rounded border-gray-300 text-noon-700">
                تعيينه مديراً أعلى
            </label>
            <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm font-medium text-white">إنشاء حساب مدير</button>
        </form>

        <div class="space-y-4">
            @foreach($admins as $admin)
                <form method="POST" action="{{ route('dashboard.admin.security.admins.update', $admin) }}" class="grid grid-cols-1 items-center gap-3 border-b border-gray-100 pb-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ $admin->name }}" required maxlength="255" class="rounded-xl border-gray-200 text-sm">
                    <input name="email" type="email" value="{{ $admin->email }}" required class="rounded-xl border-gray-200 text-sm">
                    <input name="phone" type="tel" value="{{ $admin->phone }}" placeholder="رقم الهاتف" class="rounded-xl border-gray-200 text-sm">
                    <select name="status" required class="rounded-xl border-gray-200 text-sm">
                        @foreach(['active' => 'نشط', 'inactive' => 'غير نشط', 'suspended' => 'موقوف'] as $value => $label)<option value="{{ $value }}" @selected($admin->status === $value)>{{ $label }}</option>@endforeach
                    </select>
                    <input name="password" type="password" minlength="12" placeholder="كلمة مرور جديدة (اتركها فارغة للإبقاء)" class="rounded-xl border-gray-200 text-sm">
                    <input name="password_confirmation" type="password" minlength="12" placeholder="تأكيد كلمة المرور الجديدة" class="rounded-xl border-gray-200 text-sm">
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="hidden" name="super_admin" value="0">
                        <input type="checkbox" name="super_admin" value="1" @checked($admin->super_admin) class="rounded border-gray-300 text-noon-700">
                        مدير أعلى
                    </label>
                    <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm">حفظ حساب المدير</button>
                </form>
            @endforeach
        </div>
        @if($admins->hasPages())<div>{{ $admins->appends(request()->except('admins_page'))->links() }}</div>@endif
    </section>
@endif

<section class="rounded-2xl border border-gray-100 bg-white p-5">
    <h3 class="mb-4 font-bold text-gray-800">سجل التدقيق</h3>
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
