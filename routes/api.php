<?php

use App\Http\Controllers\AreaSeccionControlador;
use App\Http\Controllers\AutenticacionControlador;
use App\Http\Controllers\EtapaProductivaControlador;
use App\Http\Controllers\FincaControlador;
use App\Http\Controllers\LoteControlador;
use App\Http\Controllers\ReporteControlador;
use App\Http\Controllers\SeccionControlador;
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

    // Módulo de Estructura Física: Fincas, Lotes y Secciones (Persona 3)
    Route::middleware(['permiso.operacion'])->group(function () {
        // Fincas
        Route::get('/fincas', [FincaControlador::class, 'ListarFincas']);
        Route::post('/fincas', [FincaControlador::class, 'RegistrarFinca']);
        Route::get('/fincas/{id}', [FincaControlador::class, 'ConsultarFinca']);
        Route::match(['put', 'patch'], '/fincas/{id}', [FincaControlador::class, 'ActualizarFinca']);
        Route::delete('/fincas/{id}', [FincaControlador::class, 'EliminarFinca']);
        Route::get('/fincas/{id}/lotes', [FincaControlador::class, 'ListarLotesDeFinca']);
        Route::post('/fincas/{id}/lotes', [LoteControlador::class, 'RegistrarLoteEnFinca']);

        // Lotes
        Route::get('/lotes', [LoteControlador::class, 'ListarLotes']);
        Route::post('/lotes', [LoteControlador::class, 'RegistrarLote']);
        Route::get('/lotes/{id}', [LoteControlador::class, 'ConsultarLote']);
        Route::match(['put', 'patch'], '/lotes/{id}', [LoteControlador::class, 'ActualizarLote']);
        Route::delete('/lotes/{id}', [LoteControlador::class, 'EliminarLote']);
        Route::get('/lotes/{id}/secciones', [LoteControlador::class, 'ListarSeccionesDeLote']);
        Route::get('/lotes/{id}/areas', [LoteControlador::class, 'ConsultarAreasDeLote']);

        // Secciones
        Route::get('/secciones', [SeccionControlador::class, 'ListarSecciones']);
        Route::post('/secciones', [SeccionControlador::class, 'RegistrarSeccion']);
        Route::get('/secciones/{id}', [SeccionControlador::class, 'ConsultarSeccion']);
        Route::match(['put', 'patch'], '/secciones/{id}', [SeccionControlador::class, 'ActualizarSeccion']);
        Route::delete('/secciones/{id}', [SeccionControlador::class, 'EliminarSeccion']);
    });

    /*
    |--------------------------------------------------------------------------
    | Módulo de Reportes y Resumen Productivo (Persona 5)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['permiso.operacion'])->group(function () {
        Route::get('/fincas/{id}/resumen', [ReporteControlador::class, 'ObtenerResumenFinca']);

        Route::prefix('reportes')->group(function () {
            Route::get('/areas-por-finca', [ReporteControlador::class, 'ObtenerAreasPorFinca']);
            Route::get('/areas-por-lote', [ReporteControlador::class, 'ObtenerAreasPorLote']);
            Route::get('/areas-por-seccion', [ReporteControlador::class, 'ObtenerAreasPorSeccion']);
            Route::get('/totales', [ReporteControlador::class, 'ObtenerTotalesGenerales']);
            Route::get('/produccion-por-etapa', [ReporteControlador::class, 'ObtenerProduccionPorEtapa']);
        });
    });

    // Compatibilidad
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
