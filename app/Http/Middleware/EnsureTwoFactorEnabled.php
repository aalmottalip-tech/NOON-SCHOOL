<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Exclude 2FA setup and authentication routes
        if ($request->routeIs('two-factor.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        // Mandatory for Admin and Teacher
        $isMandatory = $user->isAdmin() || $user->isTeacher();

        if ($isMandatory && ! $user->two_factor_confirmed_at) {
            return redirect()->route('two-factor.setup')->with(
                'warning',
                'المصادقة الثنائية (2FA) إلزامية لجميع حسابات الإدارة والمعلمين لضمان أمان النظام وحماية بيانات الطلاب.'
            );
        }

        return $next($request);
    }
}
