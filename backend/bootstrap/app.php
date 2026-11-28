<?php

use App\Exceptions\ApiException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $esApi = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        // Formato unificado de errores de la API:
        //   { "ok": false, "codigo": "...", "mensaje": "..." }

        $exceptions->render(function (ApiException $e, Request $request) use ($esApi) {
            if (! $esApi($request)) {
                return null;
            }

            return response()->json([
                'ok' => false,
                'codigo' => $e->getCodigo(),
                'mensaje' => $e->getMensaje(),
            ], $e->getEstadoHttp());
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($esApi) {
            if (! $esApi($request)) {
                return null;
            }

            $primerError = collect($e->errors())->flatten()->first() ?? 'Datos inválidos';

            return response()->json([
                'ok' => false,
                'codigo' => 'VALIDACION',
                'mensaje' => $primerError,
            ], 422);
        });

        $exceptions->render(function (BadMethodCallException $e, Request $request) use ($esApi) {
            if (! $esApi($request)) {
                return null;
            }

            return response()->json([
                'ok' => false,
                'codigo' => 'NO_IMPLEMENTADO',
                'mensaje' => $e->getMessage(),
            ], 501);
        });

        // Fallback: cualquier otra excepción en la API se unifica.
        $exceptions->respond(function ($response, $e, Request $request) use ($esApi) {
            if ($esApi($request) && ! $response instanceof \Illuminate\Http\JsonResponse) {
                return response()->json([
                    'ok' => false,
                    'codigo' => 'ERROR_INTERNO',
                    'mensaje' => 'Error interno del servidor',
                ], 500);
            }

            return $response;
        });
    })->create();
