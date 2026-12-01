<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class VerificarPermisoOperacion
{
    /**
     * Verificar que el usuario tenga autorización según el tipo de operación HTTP y su rol:
     * - administrador: acceso total (GET, POST, PUT, PATCH, DELETE).
     * - operador: crear y editar (GET, POST, PUT, PATCH), prohibida la eliminación.
     * - consultor: solo lectura (GET, HEAD).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $Siguiente
     */
    public function handle(Request $Peticion, Closure $Siguiente): Response
    {
        $UsuarioAutenticado = $Peticion->user();

        if (!$UsuarioAutenticado) {
            throw new AuthenticationException('No se encuentra autenticado en el sistema. Proporcione un token válido.');
        }

        $RolUsuario = $UsuarioAutenticado->Rol?->nombre;
        $MetodoHttp = strtoupper($Peticion->method());

        // Administrador tiene acceso irrestricto a todas las operaciones
        if ($RolUsuario === 'admin' || $RolUsuario === 'administrador') {
            return $Siguiente($Peticion);
        }

        // Operador: puede consultar, crear y modificar, pero NO eliminar
        if ($RolUsuario === 'operador') {
            if ($MetodoHttp === 'DELETE') {
                throw new AccessDeniedHttpException('El rol operador no cuenta con permisos para eliminar recursos del sistema.');
            }

            return $Siguiente($Peticion);
        }

        // Consultor: solo operaciones de lectura (GET, HEAD, OPTIONS)
        if ($RolUsuario === 'consultor') {
            if (in_array($MetodoHttp, ['GET', 'HEAD', 'OPTIONS'])) {
                return $Siguiente($Peticion);
            }

            throw new AccessDeniedHttpException('El rol consultor únicamente tiene permisos de lectura.');
        }

        throw new AccessDeniedHttpException('No cuenta con los privilegios necesarios para ejecutar esta operación.');
    }
}
