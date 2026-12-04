<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarLotePeticion;
use App\Http\Requests\RegistrarLotePeticion;
use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoteControlador extends ControladorBase
{
    /**
     * Listar todos los lotes registrados (opcionalmente filtrados por finca_id).
     */
    public function ListarLotes(Request $Peticion): JsonResponse
    {
        $ConsultaLotes = Lote::with('Finca')->withCount('Secciones')->orderBy('id');

        if ($Peticion->filled('finca_id')) {
            $ConsultaLotes->where('finca_id', $Peticion->integer('finca_id'));
        }

        $ListaDeLotes = $ConsultaLotes->get();

        return $this->RespuestaExitosa(
            $ListaDeLotes,
            'Lista de lotes obtenida exitosamente'
        );
    }

    /**
     * Consultar el detalle de un lote específico.
     */
    public function ConsultarLote(int $IdLote): JsonResponse
    {
        $LoteEncontrado = Lote::with(['Finca', 'Secciones'])->find($IdLote);

        if (!$LoteEncontrado) {
            return $this->RespuestaNoEncontrado('El lote solicitado no fue encontrado.');
        }

        $DatosLote = $LoteEncontrado->toArray();
        $DatosLote['area_ocupada_secciones'] = round($LoteEncontrado->CalcularAreaOcupadaSecciones(), 2);
        $DatosLote['area_disponible'] = round($LoteEncontrado->CalcularAreaDisponible(), 2);

        return $this->RespuestaExitosa(
            $DatosLote,
            'Lote consultado exitosamente'
        );
    }

    /**
     * Registrar un nuevo lote indicando la finca en el cuerpo de la petición.
     */
    public function RegistrarLote(RegistrarLotePeticion $Peticion): JsonResponse
    {
        $DatosValidados = $Peticion->validated();
        $DatosValidados['estado'] = $DatosValidados['estado'] ?? 'activo';

        $NuevoLote = Lote::create($DatosValidados);

        return $this->RespuestaExitosa(
            $NuevoLote->load('Finca'),
            'Lote registrado exitosamente',
            Response::HTTP_CREATED
        );
    }

    /**
     * Registrar un nuevo lote asociado directamente a una finca por ruta.
     */
    public function RegistrarLoteEnFinca(RegistrarLotePeticion $Peticion, int $IdFinca): JsonResponse
    {
        $FincaPadre = Finca::find($IdFinca);

        if (!$FincaPadre) {
            return $this->RespuestaNoEncontrado('La finca especificada no fue encontrada.');
        }

        $DatosValidados = $Peticion->validated();
        $DatosValidados['finca_id'] = $FincaPadre->id;
        $DatosValidados['estado'] = $DatosValidados['estado'] ?? 'activo';

        $NuevoLote = Lote::create($DatosValidados);

        return $this->RespuestaExitosa(
            $NuevoLote->load('Finca'),
            'Lote registrado en la finca exitosamente',
            Response::HTTP_CREATED
        );
    }

    /**
     * Actualizar los datos de un lote existente.
     */
    public function ActualizarLote(ActualizarLotePeticion $Peticion, int $IdLote): JsonResponse
    {
        $LoteEncontrado = Lote::find($IdLote);

        if (!$LoteEncontrado) {
            return $this->RespuestaNoEncontrado('El lote solicitado no fue encontrado.');
        }

        $DatosValidados = $Peticion->validated();
        $LoteEncontrado->update($DatosValidados);

        return $this->RespuestaExitosa(
            $LoteEncontrado->fresh()->load('Finca'),
            'Lote actualizado exitosamente'
        );
    }

    /**
     * Realizar la eliminación lógica (SoftDelete) de un lote.
     */
    public function EliminarLote(int $IdLote): JsonResponse
    {
        $LoteEncontrado = Lote::find($IdLote);

        if (!$LoteEncontrado) {
            return $this->RespuestaNoEncontrado('El lote solicitado no fue encontrado.');
        }

        $LoteEncontrado->delete();

        return $this->RespuestaExitosa(
            null,
            'Lote eliminado lógicamente exitosamente'
        );
    }

    /**
     * Listar todas las secciones pertenecientes a un lote específico.
     */
    public function ListarSeccionesDeLote(int $IdLote): JsonResponse
    {
        $LoteEncontrado = Lote::find($IdLote);

        if (!$LoteEncontrado) {
            return $this->RespuestaNoEncontrado('El lote solicitado no fue encontrado.');
        }

        $ListaDeSecciones = $LoteEncontrado->Secciones()
            ->with('DistribucionArea')
            ->orderBy('id')
            ->get();

        return $this->RespuestaExitosa(
            $ListaDeSecciones,
            'Secciones del lote obtenidas exitosamente'
        );
    }

    /**
     * Consultar el resumen consolidado de áreas de un lote y sus secciones.
     */
    public function ConsultarAreasDeLote(int $IdLote): JsonResponse
    {
        $LoteEncontrado = Lote::with(['Secciones.DistribucionArea'])->find($IdLote);

        if (!$LoteEncontrado) {
            return $this->RespuestaNoEncontrado('El lote solicitado no fue encontrado.');
        }

        $AreaSinPreparar = 0.0;
        $AreaPreparada = 0.0;
        $AreaSembrada = 0.0;
        $AreaDisponibleSecciones = 0.0;

        $DetalleSecciones = $LoteEncontrado->Secciones->map(function ($SeccionActual) use (
            &$AreaSinPreparar,
            &$AreaPreparada,
            &$AreaSembrada,
            &$AreaDisponibleSecciones
        ) {
            $Distribucion = $SeccionActual->DistribucionArea;
            $SinPreparar = $Distribucion ? (float) $Distribucion->area_sin_preparar : 0.0;
            $Preparada = $Distribucion ? (float) $Distribucion->area_preparada : 0.0;
            $Sembrada = $Distribucion ? (float) $Distribucion->area_sembrada : 0.0;
            $Disponible = $Distribucion ? (float) $Distribucion->area_disponible : (float) $SeccionActual->area_total_hectareas;

            $AreaSinPreparar += $SinPreparar;
            $AreaPreparada += $Preparada;
            $AreaSembrada += $Sembrada;
            $AreaDisponibleSecciones += $Disponible;

            return [
                'id' => $SeccionActual->id,
                'codigo' => $SeccionActual->codigo,
                'nombre' => $SeccionActual->nombre,
                'area_total_hectareas' => round((float) $SeccionActual->area_total_hectareas, 2),
                'estado_utilizacion' => $SeccionActual->estado_utilizacion,
                'area_sin_preparar' => round($SinPreparar, 2),
                'area_preparada' => round($Preparada, 2),
                'area_sembrada' => round($Sembrada, 2),
                'area_disponible' => round($Disponible, 2),
            ];
        });

        $ResumenAreas = [
            'lote_id' => $LoteEncontrado->id,
            'codigo' => $LoteEncontrado->codigo,
            'nombre' => $LoteEncontrado->nombre,
            'area_total_hectareas' => round((float) $LoteEncontrado->area_total_hectareas, 2),
            'area_asignada_secciones' => round($LoteEncontrado->CalcularAreaOcupadaSecciones(), 2),
            'area_libre_sin_asignar' => round($LoteEncontrado->CalcularAreaDisponible(), 2),
            'distribucion_consolidada' => [
                'area_sin_preparar' => round($AreaSinPreparar, 2),
                'area_preparada' => round($AreaPreparada, 2),
                'area_sembrada' => round($AreaSembrada, 2),
                'area_disponible' => round($AreaDisponibleSecciones, 2),
            ],
            'secciones' => $DetalleSecciones,
        ];

        return $this->RespuestaExitosa(
            $ResumenAreas,
            'Resumen de áreas del lote obtenido exitosamente'
        );
    }
}
