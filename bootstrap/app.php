<?php

use App\Http\Middleware\EnsureValidApiToken;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'api.token' => EnsureValidApiToken::class,
        ]);

        $middleware->redirectTo(
            guests: '/login',
            users: function (): string {
                $role = auth()->user()?->role;

                return match ($role) {
                    'super_admin' => '/super-admin/beranda',
                    'admin' => '/admin/beranda',
                    'dosen' => '/dosen/beranda',
                    'dewan_skripsi' => '/dewan-skripsi/beranda',
                    'gkm' => '/gkm/beranda',
                    default => '/mahasiswa/beranda',
                };
            },
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
