<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="نون، منظومة مدرسية تجمع الإدارة الأكاديمية والتواصل ومتابعة التحصيل في مكان واحد.">
    <title>مدرسة نون الأهلية | منظومة مدرسية متكاملة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f7f5f2] font-sans text-stone-800 antialiased" style="font-family: 'Cairo', sans-serif;">
    <header class="border-b border-stone-200/80 bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-noon-700 text-xl font-extrabold text-white shadow-md shadow-noon-900/15">ن</span>
                <span>
                    <span class="block text-lg font-extrabold leading-tight text-stone-900">مدرسة نون</span>
                    <span class="text-xs font-medium text-stone-500">تعليم ينمو بثقة</span>
                </span>
            </a>
            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-noon-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-noon-800 focus:outline-none focus:ring-2 focus:ring-noon-400 focus:ring-offset-2 sm:px-5">
                <span>تسجيل الدخول</span>
                <span aria-hidden="true">←</span>
            </a>
        </nav>
    </header>

    <main>
        <section class="relative isolate overflow-hidden">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-noon-50 via-[#f7f5f2] to-white"></div>
            <div class="absolute -left-20 top-10 -z-10 h-64 w-64 rounded-full bg-noon-100/70 blur-3xl"></div>
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1.05fr_0.95fr] lg:px-8 lg:py-28">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-noon-200 bg-white/80 px-3.5 py-2 text-xs font-bold text-noon-800 shadow-sm">
                        <span class="h-2 w-2 rounded-full bg-noon-500"></span>
                        منظومة مدرسية متكاملة
                    </span>
                    <h1 class="mt-6 text-4xl font-extrabold leading-[1.35] tracking-tight text-stone-900 sm:text-5xl lg:text-6xl">
                        كل ما يحتاجه
                        <span class="text-noon-700">مجتمع المدرسة،</span>
                        في مكان واحد
                    </h1>
                    <p class="mt-5 max-w-xl text-base leading-8 text-stone-600 sm:text-lg">
                        نون يسهّل إدارة اليوم الدراسي، ويربط الإدارة والمعلمين والطلاب وأولياء الأمور بتجربة واضحة تناسب دور كل مستخدم.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-noon-700 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-noon-900/15 transition hover:-translate-y-0.5 hover:bg-noon-800">
                            الدخول إلى بوابة المدرسة <span aria-hidden="true">←</span>
                        </a>
                        <a href="#school-services" class="inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-6 py-3.5 text-sm font-bold text-stone-700 transition hover:border-noon-300 hover:text-noon-800">
                            اكتشف خدمات نون
                        </a>
                    </div>
                    <div class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-sm text-stone-600">
                        <span class="inline-flex items-center gap-2"><span class="text-noon-600">✓</span> متابعة أكاديمية منظمة</span>
                        <span class="inline-flex items-center gap-2"><span class="text-noon-600">✓</span> تواصل مدرسي أوضح</span>
                    </div>
                </div>

                <div class="relative mx-auto w-full max-w-xl">
                    <div class="absolute -inset-4 rounded-[2rem] bg-gradient-to-br from-noon-200/70 to-noon-50 blur-2xl"></div>
                    <div class="relative rounded-[1.75rem] border border-white bg-white p-5 shadow-2xl shadow-stone-900/10 sm:p-7">
                        <div class="flex items-center justify-between gap-4 border-b border-stone-100 pb-5">
                            <div>
                                <p class="text-xs font-semibold text-stone-500">مساحة المدرسة</p>
                                <h2 class="mt-1 text-lg font-extrabold text-stone-900">يوم دراسي أكثر ترابطاً</h2>
                            </div>
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-noon-50 text-2xl" aria-hidden="true">🏫</span>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-3">
                            <div class="rounded-2xl bg-[#fbf8f4] p-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-xl shadow-sm" aria-hidden="true">📚</span>
                                <h3 class="mt-3 text-sm font-bold text-stone-800">التعلّم</h3>
                                <p class="mt-1 text-xs leading-6 text-stone-500">جداول ومواد ونتائج دراسية</p>
                            </div>
                            <div class="rounded-2xl bg-[#fbf8f4] p-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-xl shadow-sm" aria-hidden="true">👩‍🏫</span>
                                <h3 class="mt-3 text-sm font-bold text-stone-800">التدريس</h3>
                                <p class="mt-1 text-xs leading-6 text-stone-500">حضور وامتحانات ومتابعة الصف</p>
                            </div>
                            <div class="rounded-2xl bg-[#fbf8f4] p-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-xl shadow-sm" aria-hidden="true">👨‍👩‍👧</span>
                                <h3 class="mt-3 text-sm font-bold text-stone-800">الأسرة</h3>
                                <p class="mt-1 text-xs leading-6 text-stone-500">متابعة الأبناء والتواصل</p>
                            </div>
                            <div class="rounded-2xl bg-[#fbf8f4] p-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-xl shadow-sm" aria-hidden="true">📋</span>
                                <h3 class="mt-3 text-sm font-bold text-stone-800">الإدارة</h3>
                                <p class="mt-1 text-xs leading-6 text-stone-500">إدارة العمليات المدرسية</p>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center gap-3 rounded-2xl bg-noon-900 p-4 text-white">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-xl" aria-hidden="true">🔒</span>
                            <div>
                                <p class="text-sm font-bold">بوابة واحدة لكل دور</p>
                                <p class="mt-0.5 text-xs text-noon-200">تجربة منظمة مع صلاحيات تناسب المستخدم</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="school-services" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-sm font-bold text-noon-700">خدمات نون</span>
                <h2 class="mt-3 text-3xl font-extrabold text-stone-900 sm:text-4xl">واجهة تناسب طبيعة المدرسة</h2>
                <p class="mt-4 leading-7 text-stone-600">تصل كل فئة إلى ما تحتاجه من أدوات ومعلومات ضمن تجربة واحدة سهلة الاستخدام.</p>
            </div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['icon' => '🧭', 'title' => 'الإدارة المدرسية', 'description' => 'إدارة الهيكل الأكاديمي والطلاب والموظفين والشؤون المالية.'],
                    ['icon' => '📝', 'title' => 'المعلمون', 'description' => 'متابعة الجداول والحضور والامتحانات والدرجات.'],
                    ['icon' => '🎓', 'title' => 'الطلاب', 'description' => 'الوصول إلى الجدول والنتائج والحضور والوثائق.'],
                    ['icon' => '🤝', 'title' => 'أولياء الأمور', 'description' => 'متابعة الأبناء والنتائج والإعلانات والرسوم.'],
                ] as $service)
                    <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-lg hover:shadow-stone-900/5">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-noon-50 text-2xl" aria-hidden="true">{{ $service['icon'] }}</span>
                        <h3 class="mt-4 font-bold text-stone-900">{{ $service['title'] }}</h3>
                        <p class="mt-2 text-sm leading-7 text-stone-600">{{ $service['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="border-t border-stone-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 text-center text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:text-right lg:px-8">
            <p>© {{ now()->year }} مدرسة نون الأهلية. جميع الحقوق محفوظة.</p>
            <a href="{{ route('login') }}" class="font-bold text-noon-700 transition hover:text-noon-900">الدخول إلى بوابة المدرسة</a>
        </div>
    </footer>
</body>
</html>
