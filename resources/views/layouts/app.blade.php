<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'مدرسة نون') - نظام الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-[#f7f5f2] font-sans text-stone-800 antialiased" style="font-family: 'Cairo', 'Tajawal', sans-serif;">

<div class="flex min-h-screen lg:h-screen lg:overflow-hidden">
    <button id="school-sidebar-backdrop" type="button" class="fixed inset-0 z-20 hidden bg-stone-950/45 backdrop-blur-[2px] lg:hidden" aria-label="إغلاق القائمة"></button>

    <!-- Sidebar -->
    <aside id="school-sidebar" class="fixed inset-y-0 right-0 z-30 flex w-72 translate-x-full flex-col overflow-y-auto bg-noon-900 text-white shadow-2xl transition-transform duration-300 lg:static lg:z-auto lg:translate-x-0 lg:shadow-none">
        <!-- Logo -->
        <div class="border-b border-white/10 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-noon-500 text-xl font-extrabold shadow-lg shadow-black/10">ن</div>
                <div>
                    <h1 class="text-lg font-bold leading-none">نون</h1>
                    <p class="mt-1 text-xs text-noon-200">المدرسة الإلكترونية</p>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 space-y-1 p-4">
            @php
                $currentUser = auth()->user();
                $role = $currentUser->isAdmin() ? 'admin' : $currentUser->schoolRole();
            @endphp

            @if($role === 'admin')
                <x-nav-item route="dashboard.admin" icon="🏠" label="لوحة التحكم" />
                <x-nav-group label="الهيكل الأكاديمي">
                    @can('academic.view')<x-nav-item route="dashboard.admin.academic.index" icon="📚" label="الصفوف والشعب والمواد" />@endcan
                    @can('timetable.view')<x-nav-item route="dashboard.admin.timetable.index" icon="📅" label="الجداول الأسبوعية" />@endcan
                </x-nav-group>
                <x-nav-group label="الطلاب">
                    @can('enrollments.manage')<x-nav-item route="dashboard.admin.students.index" icon="👨‍🎓" label="قوائم الطلاب" />@endcan
                    @can('hr.attendance.view')<x-nav-item route="dashboard.admin.attendance.index" icon="✅" label="الحضور والغياب" />@endcan
                    @can('exams.view')<x-nav-item route="dashboard.admin.exams.index" icon="📝" label="الامتحانات والدرجات" />@endcan
                    @can('promotion.manage')<x-nav-item route="dashboard.admin.lifecycle.index" icon="🔄" label="الترقية والنقل" />@endcan
                </x-nav-group>
                <x-nav-group label="الموارد البشرية">
                    @can('hr.employees.view')<x-nav-item route="dashboard.admin.hr.index" icon="👩‍💼" label="الموظفون والرواتب" />@endcan
                </x-nav-group>
                <x-nav-group label="المالية">
                    @can('finance.invoices.view')<x-nav-item route="dashboard.admin.finance.index" icon="🧾" label="الرسوم وسندات القبض" />@endcan
                </x-nav-group>
                <x-nav-group label="الإدارة">
                    @can('announcements.view')<x-nav-item route="dashboard.admin.announcements.index" icon="📢" label="الإعلانات" />@endcan
                    @can('documents.view')<x-nav-item route="dashboard.documents.index" icon="📁" label="الوثائق" />@endcan
                    @can('security.view')<x-nav-item route="dashboard.admin.security.index" icon="🔍" label="الأمان وسجل الأنشطة" />@endcan
                    @can('security.permissions.manage')<x-nav-item route="dashboard.admin.security.permissions" icon="🛡️" label="إدارة الصلاحيات" />@endcan
                    @can('announcements.view')<x-nav-item route="announcements.mine" icon="🔔" label="الإشعارات والتفضيلات" />@endcan
                </x-nav-group>

            @elseif($role === 'teacher')
                <x-nav-item route="dashboard.teacher" icon="🏠" label="لوحة المعلم" />
                @can('attendance.students.view')<x-nav-item route="dashboard.teacher.attendance" icon="✅" label="تسجيل الحضور" />@endcan
                @can('exams.view')<x-nav-item route="dashboard.teacher.exams" icon="📝" label="الامتحانات والدرجات" />@endcan
                @can('timetable.view')<x-nav-item route="dashboard.timetable.mine" icon="📅" label="جدولي الأسبوعي" />@endcan
                @can('documents.view')<x-nav-item route="dashboard.documents.index" icon="📁" label="الوثائق" />@endcan
                @can('announcements.view')<x-nav-item route="announcements.mine" icon="📢" label="الإعلانات" />@endcan
                <x-nav-item route="notifications.preferences" icon="🔔" label="تفضيلات الإشعارات" />

            @elseif($role === 'student')
                <x-nav-item route="dashboard.student" icon="🏠" label="لوحة الطالب" />
                @can('timetable.view')<x-nav-item route="dashboard.timetable.mine" icon="📅" label="الجدول الأسبوعي" />@endcan
                @can('exams.view')<x-nav-item route="dashboard.exams.mine" icon="📝" label="درجاتي" />@endcan
                @can('attendance.students.view')<x-nav-item route="dashboard.attendance.mine" icon="✅" label="حضوري" />@endcan
                @can('documents.view')<x-nav-item route="dashboard.documents.index" icon="📁" label="وثائقي" />@endcan
                @can('announcements.view')<x-nav-item route="announcements.mine" icon="📢" label="الإعلانات" />@endcan
                <x-nav-item route="notifications.preferences" icon="🔔" label="تفضيلات الإشعارات" />

            @elseif($role === 'guardian')
                <x-nav-item route="dashboard.guardian" icon="🏠" label="لوحة ولي الأمر" />
                @can('timetable.view')<x-nav-item route="dashboard.timetable.mine" icon="📅" label="جداول الأبناء" />@endcan
                @can('attendance.students.view')<x-nav-item route="dashboard.attendance.mine" icon="✅" label="سجل الحضور" />@endcan
                @can('exams.view')<x-nav-item route="dashboard.exams.mine" icon="📝" label="نتائج الأبناء" />@endcan
                @can('documents.view')<x-nav-item route="dashboard.documents.index" icon="📁" label="وثائق الأبناء" />@endcan
                @can('announcements.view')<x-nav-item route="announcements.mine" icon="📢" label="الإعلانات" />@endcan
                <x-nav-item route="notifications.preferences" icon="🔔" label="تفضيلات الإشعارات" />
            @endif
        </nav>

        <!-- User info at bottom -->
        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3 mb-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-noon-700 text-sm font-bold ring-2 ring-white/10">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-noon-200">
                        @switch($currentUser->schoolRole())
                            @case('admin') مدير @break
                            @case('teacher') مدرس @break
                            @case('student') طالب @break
                            @case('guardian') ولي أمر @break
                        @endswitch
                    </p>
                </div>
            </div>
            @if(auth()->user()->two_factor_confirmed_at)
                <span class="inline-flex items-center gap-1 text-xs bg-green-800 text-green-200 px-2 py-0.5 rounded-full mb-2">
                    🔒 التحقق الثنائي مفعّل
                </span>
            @else
                <a href="{{ route('two-factor.setup') }}" class="inline-flex items-center gap-1 text-xs bg-yellow-700 text-yellow-200 px-2 py-0.5 rounded-full mb-2 hover:bg-yellow-600">
                    ⚠️ فعّل التحقق الثنائي
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-lg py-2 text-right text-sm text-noon-200 transition-colors hover:bg-white/10 hover:text-white">
                    🚪 تسجيل الخروج
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex min-w-0 flex-1 flex-col lg:overflow-hidden">
        <!-- Top Bar -->
        <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-stone-200/80 bg-white/95 px-4 py-3 shadow-sm backdrop-blur sm:px-6 sm:py-4">
            <div class="flex min-w-0 items-center gap-3">
                <button id="school-sidebar-toggle" type="button" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-stone-200 text-xl text-noon-700 transition hover:bg-noon-50 lg:hidden" aria-controls="school-sidebar" aria-expanded="false" aria-label="فتح القائمة">
                    <span aria-hidden="true">☰</span>
                </button>
                <div class="min-w-0">
                    <h2 class="truncate text-lg font-bold text-stone-800 sm:text-xl">@yield('page-title', 'لوحة التحكم')</h2>
                    @hasSection('breadcrumb')
                        <nav class="mt-0.5 truncate text-xs text-stone-500 sm:text-sm">@yield('breadcrumb')</nav>
                    @endif
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <span class="hidden text-sm text-stone-500 md:inline">{{ now()->locale('ar')->isoFormat('dddd، D MMMM YYYY') }}</span>
                @if(!auth()->user()->two_factor_confirmed_at && (auth()->user()->isAdmin() || auth()->user()->isTeacher()))
                    <a href="{{ route('two-factor.setup') }}" class="rounded-xl bg-amber-50 px-2.5 py-2 text-xs font-medium text-amber-800 transition-colors hover:bg-amber-100 sm:px-3">
                        <span class="sm:hidden" aria-hidden="true">⚠️</span><span class="hidden sm:inline">⚠️ يلزم تفعيل التحقق الثنائي</span>
                    </a>
                @endif
            </div>
        </header>

        <!-- Page Content -->
        <main class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:p-7">
            @if(session('success'))
                <div class="mb-4 flex items-center gap-2 rounded-2xl border border-green-200 bg-green-50 p-4 text-green-800">
                    ✅ {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 flex items-center gap-2 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                    ❌ {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
