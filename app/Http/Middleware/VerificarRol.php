<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class VerificarRol
{
    /**
     * Manejar la petición entrante y verificar si el usuario posee los roles requeridos.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $Siguiente
     * @param  string  ...$RolesPermitidos
     */
    public function handle(Request $Peticion, Closure $Siguiente, string ...$RolesPermitidos): Response
    {
        $UsuarioAutenticado = $Peticion->user();

        if (!$UsuarioAutenticado) {
            throw new AuthenticationException('No se encuentra autenticado en el sistema. Proporcione un token válido.');
        }

        $RolUsuario = $UsuarioAutenticado->Rol?->nombre;

        if (!$RolUsuario) {
            throw new AccessDeniedHttpException('El usuario no tiene un rol asignado en el sistema.');
        }

        $TienePermiso = false;

        foreach ($RolesPermitidos as $RolRequerido) {
            $RolRequeridoLimpio = trim($RolRequerido);

            // Equivalencia entre 'admin' y 'administrador'
            if (($RolRequeridoLimpio === 'admin' || $RolRequeridoLimpio === 'administrador') &&
                ($RolUsuario === 'admin' || $RolUsuario === 'administrador')) {
                $TienePermiso = true;
                break;
            }

            if ($RolUsuario === $RolRequeridoLimpio) {
                $TienePermiso = true;
                break;
            }
        }

        if (!$TienePermiso) {
            throw new AccessDeniedHttpException('No cuenta con los permisos o privilegios necesarios para realizar esta acción.');
        }

        return $Siguiente($Peticion);
    }
}
