@extends('layouts.app')

@section('title', 'إدارة الصلاحيات')
@section('page-title', 'إدارة الأدوار والصلاحيات')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-600">تُخزّن صلاحيات كل دور أو حساب كقرار سماح أو منع؛ والوراثة تعني عدم وجود قرار مباشر.</p>
        <a href="{{ route('dashboard.admin.security.index') }}" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm text-gray-700">العودة إلى الأمان والتدقيق</a>
    </div>

    <section class="rounded-2xl border border-gray-100 bg-white p-5">
        <h2 class="mb-2 font-bold text-gray-800">إنشاء صلاحية</h2>
        <p class="mb-4 text-sm text-gray-500">استخدم مفتاحاً لاتينياً بصيغة المجال.الإجراء، مثل <code dir="ltr">reports.export</code>. المفتاح المخصص يحتاج إلى ربطه بمسار أو إجراء في التطبيق حتى يقيّد الوصول إليه.</p>
        <form method="POST" action="{{ route('dashboard.admin.security.permissions.store') }}" class="flex flex-col gap-3 sm:flex-row">
            @csrf
            <div class="flex-1">
                <label for="permission-name" class="sr-only">مفتاح الصلاحية</label>
                <input id="permission-name" name="name" value="{{ old('name') }}" required maxlength="125" pattern="[a-z][a-z0-9_-]*(\.[a-z][a-z0-9_-]*)+" placeholder="reports.export" dir="ltr" class="w-full rounded-xl border-gray-200 text-left text-sm">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <label class="sr-only" for="permission-guard">نطاق الصلاحية</label>
            <select id="permission-guard" name="guard_name" class="rounded-xl border-gray-200 text-sm">
                <option value="web" @selected(old('guard_name', 'web') === 'web')>حسابات المدرسة</option>
                <option value="admin" @selected(old('guard_name') === 'admin')>حسابات المديرين</option>
            </select>
            <button class="rounded-xl bg-noon-700 px-5 py-2.5 text-sm font-medium text-white">إنشاء الصلاحية</button>
        </form>
    </section>

    <section class="rounded-2xl border border-gray-100 bg-white p-5">
        <form method="GET" action="{{ route('dashboard.admin.security.permissions') }}" class="flex flex-wrap items-center gap-3">
            <label for="guard-filter" class="text-sm font-bold text-gray-800">نطاق الأدوار</label>
            <select id="guard-filter" name="account_type" onchange="this.form.submit()" class="rounded-xl border-gray-200 text-sm">
                <option value="school" @selected($accountType === 'school')>حسابات المدرسة</option>
                <option value="admin" @selected($accountType === 'admin')>حسابات المديرين</option>
            </select>
            @if($userSearch !== '')<input type="hidden" name="user_search" value="{{ $userSearch }}">@endif
        </form>
    </section>

    <section class="space-y-4">
        <div>
            <h2 class="font-bold text-gray-800">قرارات صلاحيات الأدوار</h2>
            <p class="mt-1 text-sm text-gray-500">«وراثة» تحذف القرار الصريح؛ والمنع يتغلب على أي سماح للدور أو للحساب.</p>
        </div>
        @foreach($roles as $role)
            @php($roleDecisions = $role->permissions->keyBy('id'))
            <form method="POST" action="{{ route('dashboard.admin.security.roles.permissions.update', $role) }}" class="rounded-2xl border border-gray-100 bg-white p-5">
                @csrf
                @method('PUT')
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-bold text-gray-800">{{ $roleLabels[$role->name] ?? $role->name }} <span class="text-xs font-normal text-gray-500" dir="ltr">({{ $role->name }})</span></h3>
                    <button class="rounded-xl border border-noon-700 px-4 py-2 text-sm font-medium text-noon-800">حفظ قرارات الدور</button>
                </div>
                @if($permissions->isEmpty())
                    <p class="text-sm text-gray-500">لا توجد صلاحيات معرفة بعد.</p>
                @else
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($permissions as $permission)
                            @php($decision = $roleDecisions->get($permission->id)?->pivot->type ?? 'inherit')
                            <label class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-gray-100 p-2.5 text-sm text-gray-700">
                                <span class="truncate" dir="ltr">{{ $permission->name }}</span>
                                <select name="decisions[{{ $permission->id }}]" class="w-28 rounded-lg border-gray-200 py-1 text-xs">
                                    <option value="inherit" @selected($decision === 'inherit')>وراثة</option>
                                    <option value="allow" @selected($decision === 'allow')>سماح</option>
                                    <option value="deny" @selected($decision === 'deny')>منع</option>
                                </select>
                            </label>
                        @endforeach
                    </div>
                @endif
            </form>
        @endforeach
    </section>

    <section class="rounded-2xl border border-gray-100 bg-white p-5">
        <h2 class="font-bold text-gray-800">قرارات صلاحيات حساب محدد</h2>
        <p class="mt-1 text-sm text-gray-500">القرار المباشر يسري على الحساب وحده؛ المنع المباشر يمنع الصلاحية حتى لو منحها أحد أدواره.</p>

        <form method="GET" action="{{ route('dashboard.admin.security.permissions') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
            <select name="account_type" class="rounded-xl border-gray-200 text-sm">
                <option value="school" @selected($accountType === 'school')>حسابات المدرسة</option>
                <option value="admin" @selected($accountType === 'admin')>حسابات المديرين</option>
            </select>
            <input name="user_search" value="{{ $userSearch }}" placeholder="ابحث بالاسم أو البريد الإلكتروني" class="flex-1 rounded-xl border-gray-200 text-sm">
            <button class="rounded-xl border border-gray-200 px-4 py-2 text-sm">بحث</button>
        </form>

        <div class="mt-4 divide-y divide-gray-100">
            @forelse($users as $user)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-gray-800">{{ $user->name }}</p>
                        <p class="truncate text-xs text-gray-500">{{ $user->email }} · {{ $accountType === 'admin' ? 'مدير' : ($roleLabels[ucfirst($user->schoolRole() ?? '')] ?? $user->schoolRole()) }}</p>
                    </div>
                    <a href="{{ route('dashboard.admin.security.permissions', ['account_type' => $accountType, 'user_search' => $userSearch, 'user_id' => $user->id]) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-xs text-gray-700">اختيار الحساب</a>
                </div>
            @empty
                <p class="py-5 text-center text-sm text-gray-500">لا توجد حسابات مطابقة.</p>
            @endforelse
        </div>
        @if($users->hasPages())
            <div class="mt-3">{{ $users->links() }}</div>
        @endif

        @if($selectedUser)
            @php($userDecisions = $selectedUser->permissions->keyBy('id'))
            <form method="POST" action="{{ $accountType === 'admin' ? route('dashboard.admin.security.admins.permissions.update', $selectedUser) : route('dashboard.admin.security.users.permissions.update', $selectedUser) }}" class="mt-5 border-t border-gray-100 pt-5">
                @csrf
                @method('PUT')
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-gray-800">قرارات الصلاحيات: {{ $selectedUser->name }}</h3>
                        <p class="text-xs text-gray-500">{{ $selectedUser->email }}</p>
                    </div>
                    <button class="rounded-xl bg-noon-700 px-4 py-2 text-sm font-medium text-white">حفظ قرارات الحساب</button>
                </div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($permissions as $permission)
                        @php($decision = $userDecisions->get($permission->id)?->pivot->type ?? 'inherit')
                        <label class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-gray-100 p-2.5 text-sm text-gray-700">
                            <span class="truncate" dir="ltr">{{ $permission->name }}</span>
                            <select name="decisions[{{ $permission->id }}]" class="w-28 rounded-lg border-gray-200 py-1 text-xs">
                                <option value="inherit" @selected($decision === 'inherit')>وراثة</option>
                                <option value="allow" @selected($decision === 'allow')>سماح</option>
                                <option value="deny" @selected($decision === 'deny')>منع</option>
                            </select>
                        </label>
                    @endforeach
                </div>
            </form>
        @endif
    </section>
</div>
@endsection
