@extends('layouts.guest')

@section('title', 'إعادة ضبط كلمة المرور')

@section('content')
<div class="text-center mb-8">
    <div class="w-16 h-16 bg-gradient-to-br from-noon-500 to-noon-700 rounded-2xl flex items-center justify-center text-3xl font-bold text-white mx-auto mb-4 shadow-lg">🔒</div>
    <h1 class="text-2xl font-bold text-gray-900">كلمة مرور جديدة</h1>
    <p class="text-gray-500 mt-1 text-sm">اختر كلمة مرور قوية وآمنة</p>
</div>

<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div>
        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">البريد الإلكتروني</label>
        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required
            class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none @error('email') border-red-400 @enderror">
        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">كلمة المرور الجديدة</label>
        <input id="password" type="password" name="password" required
            class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none @error('password') border-red-400 @enderror"
            placeholder="8 أحرف على الأقل">
        @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">تأكيد كلمة المرور</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required
            class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none"
            placeholder="أعد كتابة كلمة المرور">
    </div>

    <button type="submit" class="w-full bg-gradient-to-r from-noon-600 to-noon-700 hover:from-noon-700 hover:to-noon-800 text-white font-semibold py-3 rounded-xl transition-all duration-200 shadow-md text-sm">
        حفظ كلمة المرور الجديدة
    </button>
</form>
@endsection

