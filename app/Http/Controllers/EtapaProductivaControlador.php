<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarEtapaProductivaPeticion;
use App\Http\Requests\RegistrarEtapaProductivaPeticion;
use App\Models\EtapaProductiva;
use App\Models\HistorialEtapa;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EtapaProductivaControlador extends ControladorBase
{
    /**
     * Listar el catálogo de etapas productivas.
     */
    public function ListarEtapasProductivas(Request $Peticion): JsonResponse
    {
        $ConsultaEtapas = EtapaProductiva::query()->orderBy('orden_secuencial')->orderBy('id');

        if ($Peticion->has('activo')) {
            $ConsultaEtapas->where('activo', $Peticion->boolean('activo'));
        }

        $ListaDeEtapas = $ConsultaEtapas->get();

        return $this->RespuestaExitosa(
            $ListaDeEtapas,
            'Catálogo de etapas productivas obtenido exitosamente.'
        );
    }

    /**
     * Registrar una nueva etapa productiva en el catálogo.
     */
    public function RegistrarEtapaProductiva(RegistrarEtapaProductivaPeticion $Peticion): JsonResponse
    {
        $DatosValidados = $Peticion->validated();
        $DatosValidados['activo'] = $DatosValidados['activo'] ?? true;
        $DatosValidados['orden_secuencial'] = $DatosValidados['orden_secuencial'] ?? 1;

        $NuevaEtapa = EtapaProductiva::create($DatosValidados);

        return $this->RespuestaExitosa(
            $NuevaEtapa,
            'Etapa productiva registrada exitosamente.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Actualizar una etapa productiva existente.
     */
    public function ActualizarEtapaProductiva(ActualizarEtapaProductivaPeticion $Peticion, int $IdEtapa): JsonResponse
    {
        $EtapaEncontrada = EtapaProductiva::find($IdEtapa);

        if (! $EtapaEncontrada) {
            return $this->RespuestaNoEncontrado('La etapa productiva solicitada no fue encontrada.');
        }

        $EtapaEncontrada->update($Peticion->validated());

        return $this->RespuestaExitosa(
            $EtapaEncontrada->fresh(),
            'Etapa productiva actualizada exitosamente.'
        );
    }

    /**
     * Listar las secciones que se encuentran actualmente en una etapa productiva.
     */
    public function ListarSeccionesPorEtapa(int $IdEtapa): JsonResponse
    {
        $EtapaEncontrada = EtapaProductiva::find($IdEtapa);

        if (! $EtapaEncontrada) {
            return $this->RespuestaNoEncontrado('La etapa productiva solicitada no fue encontrada.');
        }

        $RegistrosVigentes = HistorialEtapa::query()
            ->where('etapa_productiva_id', $IdEtapa)
            ->whereNull('fecha_fin')
            ->where('estado_registro', 'vigente')
            ->whereHas('UnidadProductiva', function ($ConsultaUnidad) {
                $ConsultaUnidad->where('area_hectareas', '>', 0);
            })
            ->with('UnidadProductiva')
            ->get();

        $IdsSecciones = $RegistrosVigentes
            ->pluck('UnidadProductiva.seccion_id')
            ->filter()
            ->unique()
            ->values();

        $ListaDeSecciones = Seccion::with(['Lote.Finca', 'DistribucionArea'])
            ->whereIn('id', $IdsSecciones)
            ->get();

        $DatosRespuesta = [
            'etapa' => $EtapaEncontrada,
            'cantidad_secciones' => $ListaDeSecciones->count(),
            'area_sembrada_total' => round((float) $ListaDeSecciones->sum(function ($Seccion) {
                return (float) ($Seccion->DistribucionArea?->area_sembrada ?? 0);
            }), 2),
            'secciones' => $ListaDeSecciones,
        ];

        return $this->RespuestaExitosa(
            $DatosRespuesta,
            'Secciones asociadas a la etapa productiva obtenidas exitosamente.'
        );
    }
}
