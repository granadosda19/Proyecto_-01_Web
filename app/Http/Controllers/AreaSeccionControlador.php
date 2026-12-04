<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarAreasSeccionPeticion;
use App\Models\DistribucionArea;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AreaSeccionControlador extends ControladorBase
{
    /**
     * Consultar la distribución de áreas de una sección.
     */
    public function ConsultarAreasSeccion(int $IdSeccion): JsonResponse
    {
        $SeccionEncontrada = Seccion::with('DistribucionArea')->find($IdSeccion);

        if (! $SeccionEncontrada) {
            return $this->RespuestaNoEncontrado('La sección solicitada no fue encontrada.');
        }

        return $this->RespuestaExitosa(
            $this->ConstruirResumenAreas($SeccionEncontrada),
            'Distribución de áreas de la sección consultada exitosamente.'
        );
    }

    /**
     * Actualizar la distribución de áreas de una sección validando que la suma no supere el área total.
     */
    public function ActualizarAreasSeccion(ActualizarAreasSeccionPeticion $Peticion, int $IdSeccion): JsonResponse
    {
        $SeccionEncontrada = Seccion::with('DistribucionArea')->find($IdSeccion);

        if (! $SeccionEncontrada) {
            return $this->RespuestaNoEncontrado('La sección solicitada no fue encontrada.');
        }

        $DatosValidados = $Peticion->validated();
        $AreaTotalSeccion = round((float) $SeccionEncontrada->area_total_hectareas, 2);
        $SumaClasificada = $this->CalcularSumaClasificada($DatosValidados);

        if ($SumaClasificada > $AreaTotalSeccion) {
            return $this->RespuestaValidacion(
                [
                    'areas' => [
                        'La suma de las áreas clasificadas ('.$SumaClasificada.' ha) no puede superar el área total de la sección ('.$AreaTotalSeccion.' ha).',
                    ],
                ],
                'La distribución de áreas no es válida.'
            );
        }

        $AreaSembradaSolicitada = round((float) $DatosValidados['area_sembrada'], 2);
        $AreaSembradaUnidades = round($SeccionEncontrada->CalcularAreaTotalUnidadesProductivas(), 2);

        if ($AreaSembradaSolicitada + 0.0001 < $AreaSembradaUnidades) {
            return $this->RespuestaValidacion(
                [
                    'area_sembrada' => [
                        'El área sembrada no puede ser menor que la suma de las áreas de las unidades productivas ('.$AreaSembradaUnidades.' ha).',
                    ],
                ],
                'La distribución de áreas no es válida.'
            );
        }

        $EstadoUtilizacion = $SeccionEncontrada->estado_utilizacion;

        if ($AreaSembradaSolicitada <= 0 && $EstadoUtilizacion === 'en_produccion') {
            $EstadoUtilizacion = ((float) $DatosValidados['area_preparada'] > 0)
                ? 'en_preparacion'
                : 'disponible';
        }

        DB::transaction(function () use ($SeccionEncontrada, $DatosValidados, $EstadoUtilizacion) {
            DistribucionArea::updateOrCreate(
                ['seccion_id' => $SeccionEncontrada->id],
                [
                    'area_sin_preparar' => $DatosValidados['area_sin_preparar'],
                    'area_preparada' => $DatosValidados['area_preparada'],
                    'area_sembrada' => $DatosValidados['area_sembrada'],
                    'area_disponible' => $DatosValidados['area_disponible'],
                ]
            );

            if ($EstadoUtilizacion !== $SeccionEncontrada->estado_utilizacion) {
                $SeccionEncontrada->update(['estado_utilizacion' => $EstadoUtilizacion]);
            }
        });

        return $this->RespuestaExitosa(
            $this->ConstruirResumenAreas($SeccionEncontrada->fresh()),
            'Distribución de áreas actualizada exitosamente.'
        );
    }

    /**
     * Construir el resumen de áreas de una sección.
     */
    private function ConstruirResumenAreas(Seccion $Seccion): array
    {
        $Distribucion = $Seccion->DistribucionArea;
        $AreaSinPreparar = round((float) ($Distribucion?->area_sin_preparar ?? 0), 2);
        $AreaPreparada = round((float) ($Distribucion?->area_preparada ?? 0), 2);
        $AreaSembrada = round((float) ($Distribucion?->area_sembrada ?? 0), 2);
        $AreaDisponible = round((float) ($Distribucion?->area_disponible ?? 0), 2);
        $AreaTotal = round((float) $Seccion->area_total_hectareas, 2);
        $SumaClasificada = round($AreaSinPreparar + $AreaPreparada + $AreaSembrada + $AreaDisponible, 2);

        return [
            'seccion_id' => $Seccion->id,
            'codigo_seccion' => $Seccion->codigo,
            'area_total_hectareas' => $AreaTotal,
            'area_sin_preparar' => $AreaSinPreparar,
            'area_preparada' => $AreaPreparada,
            'area_sembrada' => $AreaSembrada,
            'area_disponible' => $AreaDisponible,
            'suma_clasificada' => $SumaClasificada,
            'area_libre' => round(max(0, $AreaTotal - $SumaClasificada), 2),
            'area_sembrada_unidades_productivas' => round($Seccion->CalcularAreaTotalUnidadesProductivas(), 2),
            'estado_utilizacion' => $Seccion->estado_utilizacion,
        ];
    }

    /**
     * Calcular la suma de las áreas clasificadas de la distribución.
     */
    private function CalcularSumaClasificada(array $DatosValidados): float
    {
        return round(
            (float) $DatosValidados['area_sin_preparar'] +
            (float) $DatosValidados['area_preparada'] +
            (float) $DatosValidados['area_sembrada'] +
            (float) $DatosValidados['area_disponible'],
            2
        );
    }
}
