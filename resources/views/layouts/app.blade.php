<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'مدرسة نون') - نظام الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Cairo', 'Tajawal', 'sans-serif'],
                    },
                    colors: {
                        noon: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        }
                    }
                }
            }
        }
    </script>
    @stack('styles')
</head>
<body class="bg-gray-50 font-sans" style="font-family: 'Cairo', 'Tajawal', sans-serif;">

<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
    <aside class="w-64 bg-noon-900 text-white flex flex-col flex-shrink-0 overflow-y-auto">
        <!-- Logo -->
        <div class="p-6 border-b border-noon-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-noon-500 rounded-xl flex items-center justify-center text-xl font-bold">ن</div>
                <div>
                    <h1 class="text-lg font-bold leading-none">نون</h1>
                    <p class="text-xs text-noon-300 mt-0.5">المدرسة الإلكترونية</p>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 p-4 space-y-1">
            @php $role = auth()->user()->role; @endphp

            @if($role === 'admin')
                <x-nav-item route="dashboard.admin" icon="🏠" label="لوحة التحكم" />
                <x-nav-group label="الهيكل الأكاديمي">
                    <x-nav-item route="dashboard.admin.academic.index" icon="📚" label="الصفوف والشعب والمواد" />
                    <x-nav-item route="dashboard.admin.timetable.index" icon="📅" label="الجداول الأسبوعية" />
                </x-nav-group>
                <x-nav-group label="الطلاب">
                    <x-nav-item route="dashboard.admin.students.index" icon="👨‍🎓" label="قوائم الطلاب" />
                    <x-nav-item route="dashboard.admin.attendance.index" icon="✅" label="الحضور والغياب" />
                    <x-nav-item route="dashboard.admin.exams.index" icon="📝" label="الامتحانات والدرجات" />
                    <x-nav-item route="dashboard.admin.lifecycle.index" icon="🔄" label="الترقية والنقل" />
                </x-nav-group>
                <x-nav-group label="الموارد البشرية">
                    <x-nav-item route="dashboard.admin.hr.index" icon="👩‍💼" label="الموظفون والرواتب" />
                </x-nav-group>
                <x-nav-group label="المالية">
                    <x-nav-item route="dashboard.admin.finance.index" icon="🧾" label="الرسوم وسندات القبض" />
                </x-nav-group>
                <x-nav-group label="الإدارة">
                    <x-nav-item route="dashboard.admin.announcements.index" icon="📢" label="الإعلانات" />
                    <x-nav-item route="dashboard.documents.index" icon="📁" label="الوثائق" />
                    <x-nav-item route="dashboard.admin.security.index" icon="🔍" label="الأمان وسجل الأنشطة" />
                    <x-nav-item route="announcements.mine" icon="🔔" label="الإشعارات والتفضيلات" />
                </x-nav-group>

            @elseif($role === 'teacher')
                <x-nav-item route="dashboard.teacher" icon="🏠" label="لوحة المعلم" />
                <x-nav-item route="dashboard.teacher.attendance" icon="✅" label="تسجيل الحضور" />
                <x-nav-item route="dashboard.teacher.exams" icon="📝" label="الامتحانات والدرجات" />
                <x-nav-item route="dashboard.timetable.mine" icon="📅" label="جدولي الأسبوعي" />
                <x-nav-item route="dashboard.documents.index" icon="📁" label="الوثائق" />
                <x-nav-item route="announcements.mine" icon="📢" label="الإعلانات" />
                <x-nav-item route="notifications.preferences" icon="🔔" label="تفضيلات الإشعارات" />

            @elseif($role === 'student')
                <x-nav-item route="dashboard.student" icon="🏠" label="لوحة الطالب" />
                <x-nav-item route="dashboard.timetable.mine" icon="📅" label="الجدول الأسبوعي" />
                <x-nav-item route="dashboard.exams.mine" icon="📝" label="درجاتي" />
                <x-nav-item route="dashboard.attendance.mine" icon="✅" label="حضوري" />
                <x-nav-item route="dashboard.documents.index" icon="📁" label="وثائقي" />
                <x-nav-item route="announcements.mine" icon="📢" label="الإعلانات" />
                <x-nav-item route="notifications.preferences" icon="🔔" label="تفضيلات الإشعارات" />

            @elseif($role === 'guardian')
                <x-nav-item route="dashboard.guardian" icon="🏠" label="لوحة ولي الأمر" />
                <x-nav-item route="dashboard.timetable.mine" icon="📅" label="جداول الأبناء" />
                <x-nav-item route="dashboard.attendance.mine" icon="✅" label="سجل الحضور" />
                <x-nav-item route="dashboard.exams.mine" icon="📝" label="نتائج الأبناء" />
                <x-nav-item route="dashboard.documents.index" icon="📁" label="وثائق الأبناء" />
                <x-nav-item route="announcements.mine" icon="📢" label="الإعلانات" />
                <x-nav-item route="notifications.preferences" icon="🔔" label="تفضيلات الإشعارات" />
            @endif
        </nav>

        <!-- User info at bottom -->
        <div class="p-4 border-t border-noon-800">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 bg-noon-600 rounded-full flex items-center justify-center text-sm font-bold">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-noon-400">
                        @switch(auth()->user()->role)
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
                <button type="submit" class="w-full text-right text-sm text-noon-300 hover:text-white transition-colors py-1">
                    🚪 تسجيل الخروج
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Bar -->
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-800">@yield('page-title', 'لوحة التحكم')</h2>
                @hasSection('breadcrumb')
                    <nav class="text-sm text-gray-500 mt-0.5">@yield('breadcrumb')</nav>
                @endif
            </div>
            <div class="flex items-center gap-4">
                <span class="text-sm text-gray-500">{{ now()->locale('ar')->isoFormat('dddd، D MMMM YYYY') }}</span>
                @if(!auth()->user()->two_factor_confirmed_at && in_array(auth()->user()->role, ['admin', 'teacher']))
                    <a href="{{ route('two-factor.setup') }}" class="bg-yellow-100 text-yellow-800 text-xs px-3 py-1.5 rounded-lg hover:bg-yellow-200 transition-colors">
                        ⚠️ يلزم تفعيل التحقق الثنائي
                    </a>
                @endif
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto p-6">
            @if(session('success'))
                <div class="mb-4 bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 flex items-center gap-2">
                    ✅ {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 flex items-center gap-2">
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
