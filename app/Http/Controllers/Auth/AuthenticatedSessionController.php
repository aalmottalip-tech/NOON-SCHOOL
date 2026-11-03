<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view with optional pre-selected role tab.
     */
    public function create(Request $request, ?string $role = null): View
    {
        return view('auth.login', [
            'selectedRole' => $role ?? $request->query('role', 'all'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $user = User::where('email', $request->input('email'))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            $request->authenticate(); // triggers failure & rate limiter
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => 'هذا الحساب موقوف أو معطل حالياً. يرجى مراجعة إدارة المدرسة.',
            ]);
        }

        // Check if 2FA challenge is required
        if ($user->two_factor_secret && $user->two_factor_confirmed_at) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $request->boolean('remember'),
            ]);

            return redirect()->route('two-factor.challenge');
        }

        // Direct login
        Auth::login($user, $request->boolean('remember'));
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
        $user = Auth::user();

        if ($user) {
            AuditLog::log('user_logout', $user);
        }

        Auth::guard('web')->logout();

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

        return redirect()->intended(route('dashboard.admin'));
    }
}
