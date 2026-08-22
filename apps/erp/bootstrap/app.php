<?php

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
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: [
            '/api/internal/*',
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SentinelTrackerMiddleware::class,
            \App\Http\Middleware\SessionSandboxDatabaseMiddleware::class,
        ]);
        $middleware->alias([
            'owner' => \App\Http\Middleware\OwnerMiddleware::class,
            'employee' => \App\Http\Middleware\EmployeeMiddleware::class,
            'system.access' => \App\Http\Middleware\SystemAccessMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
