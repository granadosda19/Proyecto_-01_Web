<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarFincaPeticion;
use App\Http\Requests\RegistrarFincaPeticion;
use App\Models\Finca;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class FincaControlador extends ControladorBase
{
    /**
     * Listar todas las fincas activas o registradas (excluyendo eliminadas lógicamente).
     */
    public function ListarFincas(): JsonResponse
    {
        $ListaDeFincas = Finca::withCount('Lotes')->orderBy('id')->get();

        return $this->RespuestaExitosa(
            $ListaDeFincas,
            'Lista de fincas obtenida exitosamente'
        );
    }

    /**
     * Consultar el detalle de una finca específica con sus áreas calculadas.
     */
    public function ConsultarFinca(int $IdFinca): JsonResponse
    {
        $FincaEncontrada = Finca::with('Lotes')->find($IdFinca);

        if (!$FincaEncontrada) {
            return $this->RespuestaNoEncontrado('La finca solicitada no fue encontrada.');
        }

        $DatosFinca = $FincaEncontrada->toArray();
        $DatosFinca['area_ocupada_lotes'] = round($FincaEncontrada->CalcularAreaOcupadaLotes(), 2);
        $DatosFinca['area_disponible'] = round($FincaEncontrada->CalcularAreaDisponible(), 2);

        return $this->RespuestaExitosa(
            $DatosFinca,
            'Finca consultada exitosamente'
        );
    }

    /**
     * Registrar una nueva finca en el sistema.
     */
    public function RegistrarFinca(RegistrarFincaPeticion $Peticion): JsonResponse
    {
        $DatosValidados = $Peticion->validated();
        $DatosValidados['estado'] = $DatosValidados['estado'] ?? 'activa';
        $DatosValidados['fecha_registro'] = $DatosValidados['fecha_registro'] ?? now();

        $NuevaFinca = Finca::create($DatosValidados);

        return $this->RespuestaExitosa(
            $NuevaFinca,
            'Finca registrada exitosamente',
            Response::HTTP_CREATED
        );
    }

    /**
     * Actualizar los datos de una finca existente.
     */
    public function ActualizarFinca(ActualizarFincaPeticion $Peticion, int $IdFinca): JsonResponse
    {
        $FincaEncontrada = Finca::find($IdFinca);

        if (!$FincaEncontrada) {
            return $this->RespuestaNoEncontrado('La finca solicitada no fue encontrada.');
        }

        $DatosValidados = $Peticion->validated();
        $FincaEncontrada->update($DatosValidados);

        return $this->RespuestaExitosa(
            $FincaEncontrada->fresh(),
            'Finca actualizada exitosamente'
        );
    }

    /**
     * Realizar la eliminación lógica (SoftDelete) de una finca.
     */
    public function EliminarFinca(int $IdFinca): JsonResponse
    {
        $FincaEncontrada = Finca::find($IdFinca);

        if (!$FincaEncontrada) {
            return $this->RespuestaNoEncontrado('La finca solicitada no fue encontrada.');
        }

        $FincaEncontrada->delete();

        return $this->RespuestaExitosa(
            null,
            'Finca eliminada lógicamente exitosamente'
        );
    }

    /**
     * Listar todos los lotes pertenecientes a una finca específica.
     */
    public function ListarLotesDeFinca(int $IdFinca): JsonResponse
    {
        $FincaEncontrada = Finca::find($IdFinca);

        if (!$FincaEncontrada) {
            return $this->RespuestaNoEncontrado('La finca solicitada no fue encontrada.');
        }

        $ListaDeLotes = $FincaEncontrada->Lotes()
            ->withCount('Secciones')
            ->orderBy('id')
            ->get();

        return $this->RespuestaExitosa(
            $ListaDeLotes,
            'Lotes de la finca obtenidos exitosamente'
        );
    }
}
