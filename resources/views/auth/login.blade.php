@extends('layouts.guest')

@section('title', 'تسجيل الدخول')

@section('content')
<div class="text-center mb-8">
    <div class="w-16 h-16 bg-gradient-to-br from-noon-500 to-noon-700 rounded-2xl flex items-center justify-center text-3xl font-bold text-white mx-auto mb-4 shadow-lg">ن</div>
    <h1 class="text-2xl font-bold text-gray-900">مدرسة نون الأهلية</h1>
    <p class="text-gray-500 mt-1">نظام الإدارة المدرسي</p>
</div>

<!-- Session Status -->
@if(session('status'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 rounded-lg p-3 text-sm text-center">
        {{ session('status') }}
    </div>
@endif

<!-- Role Tabs -->
<div class="flex rounded-xl bg-gray-100 p-1 mb-6 gap-1">
    @foreach(['admin' => 'مدير', 'teacher' => 'مدرس', 'student' => 'طالب', 'guardian' => 'ولي أمر'] as $roleKey => $roleLabel)
        <button type="button"
            onclick="setRole('{{ $roleKey }}')"
            id="tab-{{ $roleKey }}"
            class="flex-1 py-1.5 px-2 rounded-lg text-sm font-medium transition-all duration-200 role-tab {{ $loop->first ? 'bg-white text-noon-700 shadow' : 'text-gray-500 hover:text-gray-700' }}">
            {{ $roleLabel }}
        </button>
    @endforeach
</div>

<form method="POST" action="{{ route('login.store') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="role_hint" id="role_hint" value="admin">

    <!-- Email -->
    <div>
        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">البريد الإلكتروني</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
            class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none transition-all @error('email') border-red-400 @enderror"
            placeholder="example@noon.test">
        @error('email')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <!-- Password -->
    <div>
        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">كلمة المرور</label>
        <div class="relative">
            <input id="password" type="password" name="password" required
                class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none transition-all @error('password') border-red-400 @enderror"
                placeholder="••••••••">
            <button type="button" onclick="togglePassword()" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                👁
            </button>
        </div>
        @error('password')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <!-- Remember me -->
    <div class="flex items-center justify-between">
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="remember" class="rounded border-gray-300 text-noon-600 focus:ring-noon-500">
            <span class="text-sm text-gray-600">تذكرني</span>
        </label>
        <a href="{{ route('password.request') }}" class="text-sm text-noon-600 hover:text-noon-800 transition-colors">
            نسيت كلمة المرور؟
        </a>
    </div>

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 rounded-xl p-3">
            @foreach ($errors->all() as $error)
                <p class="text-sm text-red-600">• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <button type="submit"
        class="w-full bg-gradient-to-r from-noon-600 to-noon-700 hover:from-noon-700 hover:to-noon-800 text-white font-semibold py-3 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg text-sm">
        تسجيل الدخول
    </button>
</form>

<script>
    function setRole(role) {
        document.getElementById('role_hint').value = role;
        document.querySelectorAll('.role-tab').forEach(btn => {
            btn.classList.remove('bg-white', 'text-noon-700', 'shadow');
            btn.classList.add('text-gray-500');
        });
        const active = document.getElementById('tab-' + role);
        active.classList.add('bg-white', 'text-noon-700', 'shadow');
        active.classList.remove('text-gray-500');
    }
    function togglePassword() {
        const pwd = document.getElementById('password');
        pwd.type = pwd.type === 'password' ? 'text' : 'password';
    }
</script>
@endsection

