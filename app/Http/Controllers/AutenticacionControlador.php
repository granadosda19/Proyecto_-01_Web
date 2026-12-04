<?php

namespace App\Http\Controllers;

use App\Http\Requests\IngresarPeticion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AutenticacionControlador extends ControladorBase
{
    /**
     * Iniciar sesión en el sistema y generar token de autenticación con Sanctum.
     */
    public function Ingresar(IngresarPeticion $Peticion): JsonResponse
    {
        $Credenciales = $Peticion->validated();

        $Usuario = User::with('Rol')->where('email', $Credenciales['email'])->first();

        if (!$Usuario || !Hash::check($Credenciales['password'], $Usuario->password)) {
            return $this->RespuestaError(
                'Las credenciales de acceso suministradas son incorrectas.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        $TokenDeAcceso = $Usuario->createToken('token_acceso')->plainTextToken;

        $DatosRespuesta = [
            'token' => $TokenDeAcceso,
            'tipo_token' => 'Bearer',
            'usuario' => [
                'id' => $Usuario->id,
                'nombre' => $Usuario->name,
                'email' => $Usuario->email,
                'rol' => $Usuario->Rol?->nombre,
            ],
        ];

        return $this->RespuestaExitosa($DatosRespuesta, 'Sesión iniciada exitosamente.');
    }

    /**
     * Cerrar sesión en el sistema y revocar el token actual del usuario.
     */
    public function Salir(Request $Peticion): JsonResponse
    {
        $UsuarioActual = $Peticion->user();

        if ($UsuarioActual) {
            $UsuarioActual->currentAccessToken()->delete();
        }

        return $this->RespuestaExitosa(null, 'Sesión cerrada exitosamente y token revocado.');
    }

    /**
     * Consultar la información del usuario actualmente autenticado.
     */
    public function ConsultarUsuarioAutenticado(Request $Peticion): JsonResponse
    {
        $UsuarioActual = $Peticion->user()->load('Rol');

        $DatosUsuario = [
            'id' => $UsuarioActual->id,
            'nombre' => $UsuarioActual->name,
            'email' => $UsuarioActual->email,
            'rol' => $UsuarioActual->Rol?->nombre,
        ];

        return $this->RespuestaExitosa($DatosUsuario, 'Información del usuario autenticado obtenida con éxito.');
    }
}
