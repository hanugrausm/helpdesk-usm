<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LogAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $response = $next($request);
        $user ??= $request->user();
        if ($request->attributes->get('restored_backup')) {
            $user = null; // Previous actor's ID may refer to a different restored account.
        }
        // Hanya metadata rute, tanpa password, isi tiket, token, atau data formulir.
        $ids = collect($request->route()->parameters())->map(
            fn ($value, $name) => $name.'='.(is_object($value) ? $value->getKey() : (int) $value)
        );
        DB::table('access_logs')->insert([
            'user_id' => $user?->id, 'role' => $user?->role,
            'method' => $request->method(), 'route' => $request->route()->getName(),
            'target' => $ids->implode(', '), 'status' => $response->getStatusCode(), 'created_at' => now(),
        ]);

        return $response;
    }
}
