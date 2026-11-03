@extends('layouts.guest')

@section('title', 'التحقق الثنائي')

@section('content')
<div class="text-center mb-8">
    <div class="w-16 h-16 bg-gradient-to-br from-noon-500 to-noon-700 rounded-2xl flex items-center justify-center text-3xl font-bold text-white mx-auto mb-4 shadow-lg">🔐</div>
    <h1 class="text-2xl font-bold text-gray-900">التحقق الثنائي</h1>
    <p class="text-gray-500 mt-1">أدخل رمز التحقق من تطبيق المصادقة</p>
</div>

<div id="totp-form">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">رمز التحقق (6 أرقام)</label>
            <input type="text" name="code" inputmode="numeric" maxlength="6" autofocus
                class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-center text-2xl tracking-widest font-mono focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none"
                placeholder="000000">
            @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="w-full bg-gradient-to-r from-noon-600 to-noon-700 hover:from-noon-700 hover:to-noon-800 text-white font-semibold py-3 rounded-xl transition-all duration-200 shadow-md">
            تحقق والدخول
        </button>
    </form>
    <div class="text-center mt-4">
        <button onclick="showRecovery()" class="text-sm text-noon-600 hover:underline">استخدام رمز الاسترداد</button>
    </div>
</div>

<div id="recovery-form" class="hidden">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">رمز الاسترداد</label>
            <input type="text" name="recovery_code" autofocus
                class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none"
                placeholder="xxxx-xxxx-xxxx">
            @error('recovery_code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="w-full bg-gradient-to-r from-noon-600 to-noon-700 hover:from-noon-700 hover:to-noon-800 text-white font-semibold py-3 rounded-xl transition-all duration-200 shadow-md">
            دخول باستخدام رمز الاسترداد
        </button>
    </form>
    <div class="text-center mt-4">
        <button onclick="showTotp()" class="text-sm text-noon-600 hover:underline">العودة إلى رمز التحقق</button>
    </div>
</div>

<script>
    function showRecovery() {
        document.getElementById('totp-form').classList.add('hidden');
        document.getElementById('recovery-form').classList.remove('hidden');
    }
    function showTotp() {
        document.getElementById('recovery-form').classList.add('hidden');
        document.getElementById('totp-form').classList.remove('hidden');
    }
</script>
@endsection

