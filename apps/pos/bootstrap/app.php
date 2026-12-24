<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Intersepsi Global 500 Error Modal Response sesuai GEMINI.md
        $exceptions->render(function (\Throwable $e, $request) {
            $errRefId = 'ERR-' . strtoupper(substr(md5(uniqid()), 0, 8)) . '-POS';
            $isDev = config('app.debug', false);
            $cleanMsg = mb_convert_encoding($e->getMessage(), 'UTF-8', 'UTF-8');

            $payload = [
                'timestamp' => now()->toIso8601String(),
                'user_identity' => $request->header('X-User-Id', 'GUEST / SYSTEM'),
                'error_reference_id' => $errRefId,
                'message' => $isDev ? $cleanMsg : 'Internal System Exception Intercepted.',
            ];

            if ($isDev) {
                $payload['exception_class'] = get_class($e);
                $payload['file'] = $e->getFile() . ':' . $e->getLine();
            }

            return response()->json([
                'success' => false,
                'message' => $cleanMsg,
                'modal_error' => $payload
            ], 500, [], JSON_INVALID_UTF8_SUBSTITUTE);
        });
    })->create();
