@extends('layouts.guest')

@section('title', 'استعادة كلمة المرور')

@section('content')
<div class="text-center mb-8">
    <div class="w-16 h-16 bg-gradient-to-br from-noon-500 to-noon-700 rounded-2xl flex items-center justify-center text-3xl font-bold text-white mx-auto mb-4 shadow-lg">🔑</div>
    <h1 class="text-2xl font-bold text-gray-900">استعادة كلمة المرور</h1>
    <p class="text-gray-500 mt-1 text-sm">أدخل بريدك الإلكتروني وسنرسل لك رابط إعادة الضبط</p>
</div>

@if(session('status'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 text-sm text-center">
        ✅ {{ session('status') }}
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <div>
        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">البريد الإلكتروني</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
            class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none @error('email') border-red-400 @enderror"
            placeholder="example@noon.test">
        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <button type="submit" class="w-full bg-gradient-to-r from-noon-600 to-noon-700 hover:from-noon-700 hover:to-noon-800 text-white font-semibold py-3 rounded-xl transition-all duration-200 shadow-md text-sm">
        إرسال رابط الاستعادة
    </button>
</form>

<div class="text-center mt-4">
    <a href="{{ route('login') }}" class="text-sm text-noon-600 hover:underline">← العودة لتسجيل الدخول</a>
</div>
@endsection

