<?php

use App\Http\Middleware\EnsureBuyerRole;
use App\Http\Middleware\EnsureTwoFactorAuthenticated;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserRole::class,
            'buyer' => EnsureBuyerRole::class,
            'two-factor-enabled' => EnsureTwoFactorEnabled::class,
            'two-factor-authenticated' => EnsureTwoFactorAuthenticated::class,
        ]);
        $middleware->appendToGroup('web', SetLocale::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: [
            'payments/midtrans/notification',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Report exceptions to Sentry when a DSN is configured.
        if (app()->bound(Integration::class)) {
            $exceptions->reportable(function (Throwable $e): void {
                Integration::captureUnhandledException($e);
            });
        }
    })->create();
