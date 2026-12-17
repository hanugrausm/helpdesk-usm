<?php

namespace App\Http\Middleware;

use App\Services\SystemSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplySystemSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }

        $s = SystemSettings::current();
        config([
            'app.name' => $s['site_name'],
            'session.lifetime' => (int) $s['session_lifetime'],
            'session.expire_on_close' => (bool) $s['expire_on_close'],
            'helpdesk.sla' => ['high' => (int) $s['sla_high'], 'medium' => (int) $s['sla_medium'], 'low' => (int) $s['sla_low']],
            'helpdesk.announcement' => $s['announcement'],
        ]);

        return $next($request);
    }
}
