<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ($user->is_active && ! $user->trashed())) {
            return $next($request);
        }

        Auth::guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => __('auth.errors.unauthenticated')], 401);
        }

        $adminPath = (string) config('admin.path', 'admin');
        $loginPath = $request->is($adminPath, $adminPath.'/*') ? '/'.$adminPath.'/login' : '/login';

        return redirect($loginPath)->withErrors([
            'login' => __('auth.errors.session_unavailable'),
        ]);
    }
}
