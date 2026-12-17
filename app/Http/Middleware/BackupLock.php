<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BackupLock
{
    public function handle(Request $request, Closure $next): Response
    {
        $db = config('database.connections.sqlite.database');
        if ($request->is('up') || config('database.default') !== 'sqlite' || $db === ':memory:' || ! is_string($db)) {
            return $next($request);
        }

        // One persistent volume and one application service. Hold through session writes.
        $lock = fopen(dirname($db).'/.helpdesk-backup.lock', 'c');
        abort_unless($lock !== false, 503, 'Penyimpanan sementara tidak tersedia.');
        $exclusive = $request->isMethod('POST') && $request->is('admin/sistem/backup', 'admin/sistem/restore');
        $mode = $exclusive ? LOCK_EX : LOCK_SH;
        try {
            $until = microtime(true) + 7;
            while (! flock($lock, $mode | LOCK_NB)) {
                if (microtime(true) >= $until) {
                    abort(503, 'Sistem sedang melakukan pencadangan atau pemulihan. Coba kembali.');
                }
                usleep(100000);
            }

            return $next($request);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
