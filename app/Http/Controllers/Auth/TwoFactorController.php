<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\RecoveryCode;

class TwoFactorController extends Controller
{
    /**
     * Show the 2FA authentication challenge page.
     */
    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.id')) {
            return $this->redirectToLogin($request);
        }

        return view('auth.two-factor-challenge');
    }

    /**
     * Verify the 2FA code or recovery code.
     */
    public function verify(
        Request $request,
        TwoFactorAuthenticationProvider $provider
    ): RedirectResponse {
        $userId = $request->session()->get('login.id');
        $guard = $request->session()->get('login.guard', 'web');

        if (! $userId) {
            return $this->redirectToLogin($request);
        }

        $user = $guard === 'admin'
            ? Admin::query()->findOrFail($userId)
            : SchoolUser::query()->findOrFail($userId);
        $expectedRole = $request->session()->get('login.expected_role');

        if ($user->status !== 'active' || ($expectedRole !== null && ! $user->hasRole(ucfirst($expectedRole)))) {
            $request->session()->forget(['login.id', 'login.guard', 'login.remember', 'login.expected_role']);

            return $this->redirectToLogin($request, $expectedRole)->withErrors([
                'email' => 'تعذر إكمال تسجيل الدخول باستخدام هذا الرابط. يرجى استخدام الرابط المخصص لحسابك.',
            ]);
        }

        $code = $request->input('code');
        $recoveryCode = $request->input('recovery_code');

        $isValid = false;

        // 1. Try TOTP code
        if ($code && $user->two_factor_secret) {
            $secret = decrypt($user->two_factor_secret);
            $isValid = $provider->verify($secret, $code);
        }

        // 2. Try recovery code
        if (! $isValid && $recoveryCode && $user->two_factor_recovery_codes) {
            $recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true) ?: [];

            foreach ($recoveryCodes as $index => $storedCode) {
                if (hash_equals($storedCode, $recoveryCode)) {
                    unset($recoveryCodes[$index]);
                    $user->forceFill([
                        'two_factor_recovery_codes' => encrypt(json_encode(array_values($recoveryCodes))),
                    ])->save();

                    $isValid = true;
                    break;
                }
            }
        }

        if (! $isValid) {
            throw ValidationException::withMessages([
                'code' => 'رمز المصادقة الثنائية أو الرمز الاحتياطي غير صحيح.',
            ]);
        }

        // Complete login
        Auth::shouldUse($guard);
        Auth::guard($guard)->login($user, $request->session()->get('login.remember', false));
        $request->session()->forget(['login.id', 'login.guard', 'login.remember', 'login.expected_role']);
        $request->session()->regenerate();

        AuditLog::log('2fa_verified', $user);

        return app(AuthenticatedSessionController::class)->redirectBasedOnRole($user);
    }

    private function redirectToLogin(Request $request, ?string $role = null): RedirectResponse
    {
        $role ??= $request->session()->get('login.expected_role');

        if ($role !== null) {
            if ($role === 'admin') {
                return redirect()->route('login');
            }

            return redirect()->route('login.role', ['role' => $role]);
        }

        return redirect()->route('login');
    }

    /**
     * Show the 2FA setup and QR code page.
     */
    public function setup(
        Request $request,
        TwoFactorAuthenticationProvider $provider
    ): View {
        $user = $request->user();

        // If not already generating a secret, generate one
        if (! $user->two_factor_secret) {
            $secret = $provider->generateSecretKey();
            $user->forceFill([
                'two_factor_secret' => encrypt($secret),
            ])->save();
        } else {
            $secret = decrypt($user->two_factor_secret);
        }

        $qrCodeSvg = $user->twoFactorQrCodeSvg();

        $recoveryCodes = [];
        if ($user->two_factor_recovery_codes) {
            $recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true) ?: [];
        }

        return view('auth.two-factor-setup', [
            'user' => $user,
            'secretKey' => $secret,
            'qrCodeSvg' => $qrCodeSvg,
            'recoveryCodes' => $recoveryCodes,
            'isConfirmed' => (bool) $user->two_factor_confirmed_at,
        ]);
    }

    /**
     * Confirm 2FA setup with a valid OTP code and generate emergency recovery codes.
     */
    public function confirm(
        Request $request,
        TwoFactorAuthenticationProvider $provider
    ): RedirectResponse {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (! $user->two_factor_secret) {
            return redirect()->route('two-factor.setup')->with('error', 'يرجى توليد مفتاح الأمان أولاً.');
        }

        $secret = decrypt($user->two_factor_secret);

        if (! $provider->verify($secret, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'رمز التحقق غير صحيح. تأكد من ضبط التوقيت في هاتفك وتطبيق المصادقة.',
            ]);
        }

        // Generate 8 fresh recovery codes
        $recoveryCodes = Collection::times(8, fn () => RecoveryCode::generate())->all();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
        ])->save();

        AuditLog::log('2fa_enabled', $user);

        return redirect()->route('two-factor.setup')->with([
            'success' => 'تم تفعيل المصادقة الثنائية (2FA) بنجاح لحسابك!',
            'recoveryCodesGenerated' => $recoveryCodes,
        ]);
    }

    /**
     * Disable 2FA (allowed only if not mandatory for the user's role).
     */
    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin() || $user->isTeacher()) {
            return back()->with('error', 'لا يمكن تعطيل المصادقة الثنائية لحسابات الإدارة والمعلمين لأنها إلزامية وفق سياسة المدرسة.');
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLog::log('2fa_disabled', $user);

        return back()->with('success', 'تم تعطيل المصادقة الثنائية بنجاح.');
    }
}
