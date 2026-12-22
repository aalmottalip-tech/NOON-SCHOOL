@extends('layouts.app')

@section('title', 'إعداد التحقق الثنائي')
@section('page-title', 'إعداد التحقق الثنائي (2FA)')

@section('content')
<div class="max-w-lg mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="bg-gradient-to-r from-noon-600 to-noon-700 p-6 text-white text-center">
            <div class="text-4xl mb-2">🔐</div>
            <h2 class="text-xl font-bold">التحقق بخطوتين</h2>
            <p class="text-noon-200 text-sm mt-1">احمِ حسابك بطبقة أمان إضافية</p>
        </div>

        <div class="p-6">
            @if(auth()->user()->two_factor_confirmed_at)
                <!-- 2FA Already Active -->
                <div class="text-center py-4">
                    <div class="text-5xl mb-4">✅</div>
                    <h3 class="text-lg font-bold text-green-700 mb-2">التحقق الثنائي مفعّل</h3>
                    <p class="text-gray-500 text-sm mb-6">حسابك محمي. يمكنك إدارة رموز الاسترداد أو تعطيل التحقق الثنائي.</p>

                    @if(auth()->user()->isAdmin() || auth()->user()->isTeacher())
                        <p class="text-xs text-red-500 bg-red-50 rounded-lg p-3 mb-4">
                            ⚠️ لا يمكن تعطيل التحقق الثنائي لحسابات المديرين والمدرسين لأسباب أمنية.
                        </p>
                    @else
                        <form method="POST" action="{{ route('two-factor.disable') }}" onsubmit="return confirm('هل أنت متأكد من تعطيل التحقق الثنائي؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-red-100 text-red-700 hover:bg-red-200 px-6 py-2 rounded-xl text-sm font-medium transition-colors">
                                تعطيل التحقق الثنائي
                            </button>
                        </form>
                    @endif
                </div>
            @else
                <!-- Setup Steps -->
                <div class="space-y-6">
                    <!-- Step 1 -->
                    <div class="flex gap-4">
                        <div class="w-8 h-8 bg-noon-100 text-noon-700 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0 mt-0.5">1</div>
                        <div>
                            <h3 class="font-semibold text-gray-800 mb-1">ثبّت تطبيق المصادقة</h3>
                            <p class="text-sm text-gray-500">مثل: Google Authenticator أو Microsoft Authenticator أو Authy</p>
                        </div>
                    </div>

                    <!-- Step 2: QR Code -->
                    <div class="flex gap-4">
                        <div class="w-8 h-8 bg-noon-100 text-noon-700 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0 mt-0.5">2</div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-800 mb-2">امسح رمز QR</h3>
                            @if(isset($qrCodeSvg))
                                <div class="bg-white border-2 border-gray-200 rounded-xl p-4 inline-block">
                                    {!! $qrCodeSvg !!}
                                </div>
                            @endif
                            @if(isset($secretKey))
                                <p class="text-xs text-gray-500 mt-2">أو أدخل المفتاح يدوياً:</p>
                                <code class="text-xs bg-gray-100 rounded px-2 py-1 block mt-1 font-mono tracking-widest">{{ $secretKey }}</code>
                            @endif
                        </div>
                    </div>

                    <!-- Step 3: Confirm -->
                    <div class="flex gap-4">
                        <div class="w-8 h-8 bg-noon-100 text-noon-700 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0 mt-0.5">3</div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-800 mb-2">أدخل رمز التحقق للتأكيد</h3>
                            <form method="POST" action="{{ route('two-factor.confirm') }}" class="space-y-3">
                                @csrf
                                <input type="text" name="code" inputmode="numeric" maxlength="6"
                                    class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-center text-2xl tracking-widest font-mono focus:ring-2 focus:ring-noon-500 focus:border-noon-500 outline-none"
                                    placeholder="000000" required>
                                @error('code') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                                <button type="submit" class="w-full bg-gradient-to-r from-noon-600 to-noon-700 hover:from-noon-700 hover:to-noon-800 text-white font-semibold py-3 rounded-xl transition-all duration-200 shadow-md text-sm">
                                    تفعيل التحقق الثنائي ✓
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

