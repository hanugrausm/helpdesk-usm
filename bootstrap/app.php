<?php

use App\Http\Middleware\AccountActive;
use App\Http\Middleware\ApplySystemSettings;
use App\Http\Middleware\BackupLock;
use App\Http\Middleware\CekRole;
use App\Http\Middleware\LogAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway terminates TLS at its edge. Trust only forwarded scheme/IP on this deployment.
        if (getenv('RAILWAY_PROJECT_ID')) {
            $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        }
        $middleware->prepend([BackupLock::class, ApplySystemSettings::class]);
        $middleware->alias([
            'cek.role' => CekRole::class,
            'aktif' => AccountActive::class,
            'log.akses' => LogAccess::class,
        ]);
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password','password','password_confirmation','code']);
    })->create();
