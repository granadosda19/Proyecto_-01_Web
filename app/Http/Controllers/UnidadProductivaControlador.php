<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarEtapaUnidadProductivaPeticion;
use App\Http\Requests\RegistrarUnidadProductivaPeticion;
use App\Models\EtapaProductiva;
use App\Models\HistorialEtapa;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class UnidadProductivaControlador extends ControladorBase
{
    /**
     * Listar las unidades productivas registradas.
     */
    public function ListarUnidadesProductivas(Request $Peticion): JsonResponse
    {
        $ConsultaUnidades = UnidadProductiva::with([
            'Seccion.Lote.Finca',
            'EtapaActual.EtapaProductiva',
        ])->orderBy('id');

        if ($Peticion->filled('seccion_id')) {
            $ConsultaUnidades->where('seccion_id', $Peticion->integer('seccion_id'));
        }

        if ($Peticion->filled('estado')) {
            $ConsultaUnidades->where('estado', $Peticion->query('estado'));
        }

        $ListaDeUnidades = $ConsultaUnidades->get();

        return $this->RespuestaExitosa(
            $ListaDeUnidades,
            'Lista de unidades productivas obtenida exitosamente.'
        );
    }

    /**
     * Registrar una unidad productiva sembrada dentro de una sección.
     */
    public function RegistrarUnidadProductiva(RegistrarUnidadProductivaPeticion $Peticion): JsonResponse
    {
        $DatosValidados = $Peticion->validated();

        $SeccionEncontrada = Seccion::with('DistribucionArea')->find($DatosValidados['seccion_id']);

        if (! $SeccionEncontrada) {
            return $this->RespuestaNoEncontrado('La sección indicada no fue encontrada.');
        }

        $AreaSembradaSeccion = round((float) ($SeccionEncontrada->DistribucionArea?->area_sembrada ?? 0), 2);

        if ($AreaSembradaSeccion <= 0) {
            return $this->RespuestaValidacion(
                [
                    'seccion_id' => [
                        'La sección no tiene área sembrada registrada, por lo que no puede recibir unidades productivas ni etapas.',
                    ],
                ],
                'No es posible registrar la unidad productiva.'
            );
        }

        $AreaSolicitada = round((float) $DatosValidados['area_hectareas'], 2);
        $SumaUnidadesActual = round($SeccionEncontrada->CalcularAreaTotalUnidadesProductivas(), 2);
        $SumaResultante = round($SumaUnidadesActual + $AreaSolicitada, 2);

        if ($SumaResultante > $AreaSembradaSeccion + 0.0001) {
            return $this->RespuestaValidacion(
                [
                    'area_hectareas' => [
                        'La suma de las áreas de las unidades productivas ('.$SumaResultante.' ha) no puede superar el área sembrada de la sección ('.$AreaSembradaSeccion.' ha).',
                    ],
                ],
                'No es posible registrar la unidad productiva.'
            );
        }

        $DatosValidados['estado'] = $DatosValidados['estado'] ?? 'activa';

        $NuevaUnidad = UnidadProductiva::create($DatosValidados);

        return $this->RespuestaExitosa(
            $NuevaUnidad->load(['Seccion.Lote.Finca']),
            'Unidad productiva registrada exitosamente.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Cambiar la etapa productiva de una unidad, cerrando el registro anterior y abriendo uno nuevo.
     */
    public function CambiarEtapaUnidadProductiva(CambiarEtapaUnidadProductivaPeticion $Peticion, int $IdUnidad): JsonResponse
    {
        $UnidadEncontrada = UnidadProductiva::with('Seccion.DistribucionArea')->find($IdUnidad);

        if (! $UnidadEncontrada) {
            return $this->RespuestaNoEncontrado('La unidad productiva solicitada no fue encontrada.');
        }

        $AreaSembradaSeccion = round((float) ($UnidadEncontrada->Seccion?->DistribucionArea?->area_sembrada ?? 0), 2);

        if ((float) $UnidadEncontrada->area_hectareas <= 0 || $AreaSembradaSeccion <= 0) {
            return $this->RespuestaValidacion(
                [
                    'unidad_productiva_id' => [
                        'No es posible asociar etapas a una unidad productiva sin área sembrada.',
                    ],
                ],
                'No es posible cambiar la etapa de la unidad productiva.'
            );
        }

        $DatosValidados = $Peticion->validated();
        $EtapaEncontrada = EtapaProductiva::find($DatosValidados['etapa_productiva_id']);

        if (! $EtapaEncontrada || ! $EtapaEncontrada->activo) {
            return $this->RespuestaValidacion(
                [
                    'etapa_productiva_id' => [
                        'La etapa productiva indicada no existe o se encuentra inactiva.',
                    ],
                ],
                'No es posible cambiar la etapa de la unidad productiva.'
            );
        }

        $FechaInicio = ! empty($DatosValidados['fecha_inicio'])
            ? Carbon::parse($DatosValidados['fecha_inicio'])->toDateString()
            : now()->toDateString();

        $RegistroVigente = $UnidadEncontrada->EtapaActual()->first();

        if ($RegistroVigente && (int) $RegistroVigente->etapa_productiva_id === (int) $EtapaEncontrada->id) {
            return $this->RespuestaValidacion(
                [
                    'etapa_productiva_id' => [
                        'La unidad productiva ya se encuentra en la etapa productiva indicada.',
                    ],
                ],
                'No es posible cambiar la etapa de la unidad productiva.'
            );
        }

        if ($RegistroVigente && $FechaInicio < $RegistroVigente->fecha_inicio->toDateString()) {
            return $this->RespuestaValidacion(
                [
                    'fecha_inicio' => [
                        'La fecha de inicio no puede ser anterior al inicio de la etapa vigente ('.$RegistroVigente->fecha_inicio->toDateString().').',
                    ],
                ],
                'No es posible cambiar la etapa de la unidad productiva.'
            );
        }

        DB::transaction(function () use ($UnidadEncontrada, $EtapaEncontrada, $RegistroVigente, $FechaInicio, $DatosValidados) {
            if ($RegistroVigente) {
                $RegistroVigente->update([
                    'fecha_fin' => $FechaInicio,
                    'estado_registro' => 'cerrado',
                ]);
            }

            HistorialEtapa::create([
                'unidad_productiva_id' => $UnidadEncontrada->id,
                'etapa_productiva_id' => $EtapaEncontrada->id,
                'fecha_inicio' => $FechaInicio,
                'fecha_fin' => null,
                'observaciones' => $DatosValidados['observaciones'] ?? null,
                'estado_registro' => 'vigente',
            ]);
        });

        return $this->RespuestaExitosa(
            $UnidadEncontrada->fresh()->load(['Seccion.Lote.Finca', 'EtapaActual.EtapaProductiva']),
            'Etapa de la unidad productiva cambiada exitosamente.'
        );
    }

    /**
     * Consultar la etapa actual (vigente) de una unidad productiva.
     */
    public function ConsultarEtapaActual(int $IdUnidad): JsonResponse
    {
        $UnidadEncontrada = UnidadProductiva::with('Seccion')->find($IdUnidad);

        if (! $UnidadEncontrada) {
            return $this->RespuestaNoEncontrado('La unidad productiva solicitada no fue encontrada.');
        }

        $RegistroVigente = $UnidadEncontrada->EtapaActual()->with('EtapaProductiva')->first();

        if (! $RegistroVigente) {
            return $this->RespuestaNoEncontrado('La unidad productiva no tiene una etapa vigente registrada.');
        }

        return $this->RespuestaExitosa(
            [
                'unidad_productiva_id' => $UnidadEncontrada->id,
                'codigo_unidad_productiva' => $UnidadEncontrada->codigo,
                'etapa_actual' => $RegistroVigente,
            ],
            'Etapa actual de la unidad productiva consultada exitosamente.'
        );
    }

    /**
     * Consultar el historial completo de etapas de una unidad productiva.
     */
    public function ConsultarHistorialEtapas(int $IdUnidad): JsonResponse
    {
        $UnidadEncontrada = UnidadProductiva::find($IdUnidad);

        if (! $UnidadEncontrada) {
            return $this->RespuestaNoEncontrado('La unidad productiva solicitada no fue encontrada.');
        }

        $Historial = $UnidadEncontrada->HistorialEtapas()
            ->with('EtapaProductiva')
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->get();

        return $this->RespuestaExitosa(
            [
                'unidad_productiva_id' => $UnidadEncontrada->id,
                'codigo_unidad_productiva' => $UnidadEncontrada->codigo,
                'cantidad_registros' => $Historial->count(),
                'historial' => $Historial,
            ],
            'Historial de etapas de la unidad productiva consultado exitosamente.'
        );
    }
}
