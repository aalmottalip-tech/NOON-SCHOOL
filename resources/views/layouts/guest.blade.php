<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>مدرسة نون الأهلية - @yield('title', 'بوابة الدخول الموحدة')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-layout flex min-h-screen flex-col justify-between bg-[#f7f5f2] text-stone-800 antialiased selection:bg-noon-200 selection:text-noon-900">

    <!-- Header / Brand -->
    <header class="border-b border-stone-200 bg-white px-4 py-5 sm:px-8">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-noon-700 text-xl font-black text-white shadow-md shadow-noon-900/15 transition-transform group-hover:scale-105">
                    <span>نـ</span>
                </div>
                <div>
                    <h1 class="text-lg font-extrabold tracking-wide text-stone-800 transition-colors group-hover:text-noon-700 sm:text-xl">مدرسة نـون الأهلية</h1>
                    <p class="text-xs font-medium text-stone-500">المنظومة الإلكترونية الأكاديمية المتكاملة</p>
                </div>
            </a>
            <div class="hidden items-center gap-2 rounded-full border border-noon-100 bg-noon-50 px-3 py-2 text-xs font-medium text-noon-800 sm:flex">
                <span class="h-2 w-2 rounded-full bg-noon-500"></span>
                <span>العام الأكاديمي 2026-2027</span>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex flex-grow items-center justify-center px-4 py-8 sm:px-6 sm:py-12">
        <div class="w-full max-w-md rounded-3xl border border-stone-200 bg-white p-6 shadow-xl shadow-stone-900/5 sm:p-8">
            @yield('content')
        </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-stone-200 bg-white px-4 py-5 text-center text-xs text-stone-500">
        <p>© 2026 مدرسة نون الأهلية. جميع الحقوق محفوظة — نظام إدارة المدارس الإلكترونية.</p>
    </footer>

</body>
</html>
