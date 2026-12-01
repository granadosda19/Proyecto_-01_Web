<?php

use App\Http\Controllers\AutenticacionControlador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de Autenticación (Públicas)
|--------------------------------------------------------------------------
*/
Route::prefix('autenticacion')->group(function () {
    Route::post('/ingresar', [AutenticacionControlador::class, 'Ingresar'])
        ->middleware('throttle:ingreso');
});

/*
|--------------------------------------------------------------------------
| Rutas Protegidas por Autenticación (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // Autenticación y sesión
    Route::prefix('autenticacion')->group(function () {
        Route::post('/salir', [AutenticacionControlador::class, 'Salir']);
        Route::get('/usuario', [AutenticacionControlador::class, 'ConsultarUsuarioAutenticado']);
    });

    // Compatibilidad
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
