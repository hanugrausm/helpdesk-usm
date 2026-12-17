<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Middleware auth sudah memastikan sesi tersedia.
        if (! in_array($request->user()->role, $roles, true)) {
            if (! $request->expectsJson() && $request->isMethod('GET')) {
                return redirect()->route('dashboard')->with('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
            }
            abort(403);
        }

        return $next($request);
    }
}
