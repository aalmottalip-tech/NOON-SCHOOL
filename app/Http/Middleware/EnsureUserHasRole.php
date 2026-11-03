<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // If user is Admin or has one of the allowed roles
        foreach ($roles as $role) {
            if ($user->hasRole($role) || strtolower($user->role) === strtolower($role)) {
                return $next($request);
            }
        }

        abort(403, 'غير مصرح لك بالوصول إلى هذه اللوحة أو المورد. هذه الصفحة مخصصة لدور آخر.');
    }
}
