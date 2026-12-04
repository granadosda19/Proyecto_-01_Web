<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'rol' => \App\Http\Middleware\VerificarRol::class,
            'permiso.operacion' => \App\Http\Middleware\VerificarPermisoOperacion::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Manejador global para respuestas JSON consistentes en la API

        // 401: No autenticado
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'exito' => false,
                    'mensaje' => 'No se encuentra autenticado en el sistema. Proporcione un token válido.',
                    'codigo' => 401,
                ], 401);
            }
        });

        // 403: Sin permisos / Acción denegada
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'exito' => false,
                    'mensaje' => 'No cuenta con los permisos o privilegios necesarios para realizar esta acción.',
                    'codigo' => 403,
                ], 403);
            }
        });

        // 404: Recurso o ruta no encontrada
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'exito' => false,
                    'mensaje' => 'El recurso o ruta solicitada no fue encontrada.',
                    'codigo' => 404,
                ], 404);
            }
        });

        // 422: Error de validación de Form Requests
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'exito' => false,
                    'mensaje' => 'Los datos proporcionados no superaron las validaciones requeridas.',
                    'codigo' => 422,
                    'errores' => $e->errors(),
                ], 422);
            }
        });

        // 429: Límite de solicitudes excedido (Rate limiting)
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'exito' => false,
                    'mensaje' => 'Ha excedido el límite permitido de peticiones. Por favor espere antes de intentar nuevamente.',
                    'codigo' => 429,
                ], 429);
            }
        });
    })->create();
