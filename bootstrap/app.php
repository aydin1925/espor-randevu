<?php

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
        $middleware->alias([
            'staff' => App\Http\Middleware\EnsureUserIsStaff::class,
            'profile.complete' => App\Http\Middleware\EnsureProfileIsComplete::class,
            'idle.timeout' => App\Http\Middleware\EnsureSessionIsNotIdle::class,
            'availability.declared' => App\Http\Middleware\EnsureAvailabilityIsDeclared::class,
        ]);

        // Guvenlik basliklari her yanitta bulunmali, bu yuzden rota
        // bazinda degil web grubuna ekleniyor.
        $middleware->web(append: [
            App\Http\Middleware\SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
