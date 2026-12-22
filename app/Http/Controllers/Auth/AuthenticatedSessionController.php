<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const ROLE_LABELS = [
        'teacher' => 'مدرس',
        'student' => 'طالب',
        'guardian' => 'ولي أمر',
    ];

    /**
     * Display the general or role-specific login view.
     */
    public function create(Request $request): View
    {
        $role = $request->route('role');

        return view('auth.login', [
            'loginRole' => $role,
            'loginRoleLabel' => $role ? self::ROLE_LABELS[$role] : null,
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $expectedRole = $request->route('role');

        $admin = Admin::query()->where('email', $request->input('email'))->first();
        $user = $admin ?? SchoolUser::query()->where('email', $request->input('email'))->first();
        $guard = $admin ? 'admin' : 'web';

        $request->validateCredentials($user);

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => 'هذا الحساب موقوف أو معطل حالياً. يرجى مراجعة إدارة المدرسة.',
            ]);
        }

        if ($expectedRole !== null && ! $user->hasRole(ucfirst($expectedRole))) {
            throw ValidationException::withMessages([
                'email' => 'تعذر تسجيل الدخول باستخدام هذا الرابط. يرجى استخدام الرابط المخصص لحسابك.',
            ]);
        }

        // Check if 2FA challenge is required
        if ($user->two_factor_secret && $user->two_factor_confirmed_at) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.guard' => $guard,
                'login.remember' => $request->boolean('remember'),
                'login.expected_role' => $expectedRole,
            ]);

            return redirect()->route('two-factor.login');
        }

        // Direct login
        Auth::shouldUse($guard);
        Auth::guard($guard)->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Audit Log entry
        AuditLog::log('user_login', $user);

        return $this->redirectBasedOnRole($user);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $guard = $user instanceof Admin ? 'admin' : 'web';

        if ($user) {
            AuditLog::log('user_logout', $user);
        }

        Auth::guard($guard)->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }

    /**
     * Redirect user to their dedicated dashboard based on their role.
     */
    public function redirectBasedOnRole(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()->intended(route('dashboard.admin'));
        }

        if ($user->isTeacher()) {
            return redirect()->intended(route('dashboard.teacher'));
        }

        if ($user->isStudent()) {
            return redirect()->intended(route('dashboard.student'));
        }

        if ($user->isGuardian()) {
            return redirect()->intended(route('dashboard.guardian'));
        }

        Auth::guard($user instanceof Admin ? 'admin' : 'web')->logout();

        return redirect()->route('login')->withErrors([
            'email' => 'هذا الحساب لا يملك دوراً مدرسياً صالحاً للدخول.',
        ]);
    }
}
