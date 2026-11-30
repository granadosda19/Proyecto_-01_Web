<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait RespuestaJsonEstandar
{
    /**
     * Respuesta exitosa estándar (200 OK / 201 Created).
     */
    protected function RespuestaExitosa(
        mixed $Datos = null,
        string $Mensaje = 'Operación ejecutada exitosamente',
        int $CodigoHttp = Response::HTTP_OK
    ): JsonResponse {
        return response()->json([
            'exito' => true,
            'mensaje' => $Mensaje,
            'datos' => $Datos,
            'codigo' => $CodigoHttp,
        ], $CodigoHttp);
    }

    /**
     * Respuesta de error genérica estándar.
     */
    protected function RespuestaError(
        string $Mensaje = 'Se produjo un error al procesar la solicitud',
        int $CodigoHttp = Response::HTTP_BAD_REQUEST,
        mixed $Errores = null
    ): JsonResponse {
        $CuerpoRespuesta = [
            'exito' => false,
            'mensaje' => $Mensaje,
            'codigo' => $CodigoHttp,
        ];

        if (!is_null($Errores)) {
            $CuerpoRespuesta['errores'] = $Errores;
        }

        return response()->json($CuerpoRespuesta, $CodigoHttp);
    }

    /**
     * Respuesta de no encontrado (404 Not Found).
     */
    protected function RespuestaNoEncontrado(
        string $Mensaje = 'El recurso solicitado no fue encontrado'
    ): JsonResponse {
        return $this->RespuestaError($Mensaje, Response::HTTP_NOT_FOUND);
    }

    /**
     * Respuesta de error de validación (422 Unprocessable Content).
     */
    protected function RespuestaValidacion(
        mixed $Errores,
        string $Mensaje = 'Los datos proporcionados no superaron las validaciones requeridas'
    ): JsonResponse {
        return $this->RespuestaError($Mensaje, Response::HTTP_UNPROCESSABLE_ENTITY, $Errores);
    }

    /**
     * Respuesta de no autenticado (401 Unauthorized).
     */
    protected function RespuestaNoAutenticado(
        string $Mensaje = 'No se ha provisto un token de autenticación válido'
    ): JsonResponse {
        return $this->RespuestaError($Mensaje, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Respuesta de no autorizado / permisos insuficientes (403 Forbidden).
     */
    protected function RespuestaNoAutorizado(
        string $Mensaje = 'No cuenta con los permisos requeridos para realizar esta acción'
    ): JsonResponse {
        return $this->RespuestaError($Mensaje, Response::HTTP_FORBIDDEN);
    }

    /**
     * Respuesta de límite de peticiones excedido (429 Too Many Requests).
     */
    protected function RespuestaLimiteExcedido(
        string $Mensaje = 'Ha excedido el límite permitido de peticiones. Intente más tarde.'
    ): JsonResponse {
        return $this->RespuestaError($Mensaje, Response::HTTP_TOO_MANY_REQUESTS);
    }
}
