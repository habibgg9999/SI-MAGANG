<?php

use App\Http\Middleware\EnsureUserIsKoordinator;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'koordinator' => EnsureUserIsKoordinator::class,
            'idempotent'  => \App\Http\Middleware\EnsureIdempotency::class,
            'role'        => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureUserIsActive::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() === 419) {
                if ($request->is('login') || $request->routeIs('login')) {
                    return redirect()->route('login')
                        ->with('error', 'Sesi formulir telah kedaluwarsa. Token keamanan baru telah dimuat, silakan klik Masuk kembali.');
                }
                if (\Illuminate\Support\Facades\Auth::check()) {
                    return back()
                        ->with('error', 'Token keamanan formulir telah kedaluwarsa. Silakan ulangi aksi Anda.');
                }
                return redirect()->route('login')
                    ->with('error', 'Sesi Anda telah kedaluwarsa. Silakan masuk kembali.');
            }
            return null;
        });
    })->create();
