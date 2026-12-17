<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user->active || $user->archived_at !== null || ! isset(User::ROLES[$user->role])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                abort(403);
            }

            return redirect()->route('login')->with('warning', 'Akun tidak aktif. Hubungi administrator.');
        }

        return $next($request);
    }
}
