<?php

use App\Http\Controllers\AutenticacionControlador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de Autenticación (Públicas con Rate Limiting)
|--------------------------------------------------------------------------
*/
Route::prefix('autenticacion')->group(function () {
    Route::post('/ingresar', [AutenticacionControlador::class, 'Ingresar'])
        ->middleware('throttle:ingreso');
});

/*
|--------------------------------------------------------------------------
| Rutas Protegidas por Autenticación (Sanctum) y Rate Limiting
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // Autenticación y sesión
    Route::prefix('autenticacion')->group(function () {
        Route::post('/salir', [AutenticacionControlador::class, 'Salir']);
        Route::get('/usuario', [AutenticacionControlador::class, 'ConsultarUsuarioAutenticado']);
    });

    // Rutas de verificación de seguridad y roles (para validación de permisos)
    Route::prefix('seguridad')->group(function () {
        Route::get('/solo-administrador', function () {
            return response()->json([
                'exito' => true,
                'mensaje' => 'Acceso exclusivo de administrador concedido.',
            ]);
        })->middleware('rol:administrador');

        Route::get('/operador-o-admin', function () {
            return response()->json([
                'exito' => true,
                'mensaje' => 'Acceso de gestión concedido.',
            ]);
        })->middleware('rol:administrador,operador');

        Route::post('/prueba-crear', function () {
            return response()->json([
                'exito' => true,
                'mensaje' => 'Recurso creado exitosamente.',
            ]);
        })->middleware('permiso.operacion');

        Route::delete('/prueba-eliminar', function () {
            return response()->json([
                'exito' => true,
                'mensaje' => 'Recurso eliminado exitosamente.',
            ]);
        })->middleware('permiso.operacion');
    });

    // Compatibilidad
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
