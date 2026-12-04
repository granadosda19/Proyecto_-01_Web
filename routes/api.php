<?php

use App\Http\Controllers\AreaSeccionControlador;
use App\Http\Controllers\AutenticacionControlador;
use App\Http\Controllers\EtapaProductivaControlador;
use App\Http\Controllers\UnidadProductivaControlador;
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

    /*
    |--------------------------------------------------------------------------
    | Módulo de Áreas, Etapas y Unidades Productivas (Persona 4)
    |--------------------------------------------------------------------------
    */

    // Consultas (disponibles para administrador, operador y consultor)
    Route::get('/secciones/{id}/areas', [AreaSeccionControlador::class, 'ConsultarAreasSeccion']);
    Route::get('/etapas-productivas', [EtapaProductivaControlador::class, 'ListarEtapasProductivas']);
    Route::get('/etapas-productivas/{id}/secciones', [EtapaProductivaControlador::class, 'ListarSeccionesPorEtapa']);
    Route::get('/unidades-productivas', [UnidadProductivaControlador::class, 'ListarUnidadesProductivas']);
    Route::get('/unidades-productivas/{id}/etapa-actual', [UnidadProductivaControlador::class, 'ConsultarEtapaActual']);
    Route::get('/unidades-productivas/{id}/historial', [UnidadProductivaControlador::class, 'ConsultarHistorialEtapas']);

    // Operaciones de escritura (administrador y operador)
    Route::middleware(['permiso.operacion'])->group(function () {
        Route::patch('/secciones/{id}/areas', [AreaSeccionControlador::class, 'ActualizarAreasSeccion']);

        Route::post('/etapas-productivas', [EtapaProductivaControlador::class, 'RegistrarEtapaProductiva']);
        Route::match(['put', 'patch'], '/etapas-productivas/{id}', [EtapaProductivaControlador::class, 'ActualizarEtapaProductiva']);

        Route::post('/unidades-productivas', [UnidadProductivaControlador::class, 'RegistrarUnidadProductiva']);
        Route::patch('/unidades-productivas/{id}/etapa', [UnidadProductivaControlador::class, 'CambiarEtapaUnidadProductiva']);
    });

    // Compatibilidad
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
