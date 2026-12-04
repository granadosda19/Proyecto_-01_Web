<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarSeccionPeticion;
use App\Http\Requests\RegistrarSeccionPeticion;
use App\Models\DistribucionArea;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SeccionControlador extends ControladorBase
{
    /**
     * Listar secciones con soporte para filtrado por condición productiva (?condicion=...).
     */
    public function ListarSecciones(Request $Peticion): JsonResponse
    {
        $ConsultaSecciones = Seccion::with(['Lote.Finca', 'DistribucionArea'])->orderBy('id');

        if ($Peticion->filled('lote_id')) {
            $ConsultaSecciones->where('lote_id', $Peticion->integer('lote_id'));
        }

        if ($Peticion->filled('condicion')) {
            $CondicionFiltro = strtolower(trim((string) $Peticion->query('condicion')));

            switch ($CondicionFiltro) {
                case 'en_produccion':
                    // Regla crítica: una sección sin área sembrada no puede aparecer como en producción
                    $ConsultaSecciones->where('estado_utilizacion', 'en_produccion')
                        ->whereHas('DistribucionArea', function ($ConsultaArea) {
                            $ConsultaArea->where('area_sembrada', '>', 0);
                        });
                    break;

                case 'sembrada':
                    $ConsultaSecciones->whereHas('DistribucionArea', function ($ConsultaArea) {
                        $ConsultaArea->where('area_sembrada', '>', 0);
                    });
                    break;

                case 'preparada':
                    $ConsultaSecciones->where(function ($ConsultaSub) {
                        $ConsultaSub->where('estado_utilizacion', 'preparada')
                            ->orWhereHas('DistribucionArea', function ($ConsultaArea) {
                                $ConsultaArea->where('area_preparada', '>', 0);
                            });
                    });
                    break;

                case 'en_preparacion':
                    $ConsultaSecciones->where('estado_utilizacion', 'en_preparacion');
                    break;

                case 'sin_preparar':
                    $ConsultaSecciones->where(function ($ConsultaSub) {
                        $ConsultaSub->where('estado_utilizacion', 'sin_preparar')
                            ->orWhereHas('DistribucionArea', function ($ConsultaArea) {
                                $ConsultaArea->where('area_sin_preparar', '>', 0);
                            });
                    });
                    break;

                case 'disponible':
                    $ConsultaSecciones->where(function ($ConsultaSub) {
                        $ConsultaSub->where('estado_utilizacion', 'disponible')
                            ->orWhereHas('DistribucionArea', function ($ConsultaArea) {
                                $ConsultaArea->where('area_disponible', '>', 0);
                            });
                    });
                    break;

                default:
                    $ConsultaSecciones->where('estado_utilizacion', $CondicionFiltro);
                    break;
            }
        }

        $ListaDeSecciones = $ConsultaSecciones->get();

        return $this->RespuestaExitosa(
            $ListaDeSecciones,
            'Lista de secciones obtenida exitosamente'
        );
    }

    /**
     * Consultar el detalle de una sección específica.
     */
    public function ConsultarSeccion(int $IdSeccion): JsonResponse
    {
        $SeccionEncontrada = Seccion::with(['Lote.Finca', 'DistribucionArea'])->find($IdSeccion);

        if (!$SeccionEncontrada) {
            return $this->RespuestaNoEncontrado('La sección solicitada no fue encontrada.');
        }

        return $this->RespuestaExitosa(
            $SeccionEncontrada,
            'Sección consultada exitosamente'
        );
    }

    /**
     * Registrar una nueva sección junto con su distribución de área inicial disponible.
     */
    public function RegistrarSeccion(RegistrarSeccionPeticion $Peticion): JsonResponse
    {
        $DatosValidados = $Peticion->validated();
        $DatosValidados['estado_utilizacion'] = $DatosValidados['estado_utilizacion'] ?? 'disponible';
        $DatosValidados['fecha_registro'] = $DatosValidados['fecha_registro'] ?? now();

        $NuevaSeccion = DB::transaction(function () use ($DatosValidados) {
            $SeccionCreada = Seccion::create($DatosValidados);

            DistribucionArea::create([
                'seccion_id' => $SeccionCreada->id,
                'area_sin_preparar' => 0.00,
                'area_preparada' => 0.00,
                'area_sembrada' => 0.00,
                'area_disponible' => $SeccionCreada->area_total_hectareas,
            ]);

            return $SeccionCreada;
        });

        return $this->RespuestaExitosa(
            $NuevaSeccion->load(['Lote', 'DistribucionArea']),
            'Sección registrada exitosamente',
            Response::HTTP_CREATED
        );
    }

    /**
     * Actualizar los datos de una sección existente.
     */
    public function ActualizarSeccion(ActualizarSeccionPeticion $Peticion, int $IdSeccion): JsonResponse
    {
        $SeccionEncontrada = Seccion::with('DistribucionArea')->find($IdSeccion);

        if (!$SeccionEncontrada) {
            return $this->RespuestaNoEncontrado('La sección solicitada no fue encontrada.');
        }

        $DatosValidados = $Peticion->validated();

        DB::transaction(function () use ($SeccionEncontrada, $DatosValidados) {
            $SeccionEncontrada->update($DatosValidados);

            if (isset($DatosValidados['area_total_hectareas']) && $SeccionEncontrada->DistribucionArea) {
                $Distribucion = $SeccionEncontrada->DistribucionArea;
                $AreaComprometida = (float) $Distribucion->area_sin_preparar +
                                    (float) $Distribucion->area_preparada +
                                    (float) $Distribucion->area_sembrada;

                $NuevaDisponible = max(0, round((float) $DatosValidados['area_total_hectareas'] - $AreaComprometida, 2));

                $Distribucion->update([
                    'area_disponible' => $NuevaDisponible,
                ]);
            }
        });

        return $this->RespuestaExitosa(
            $SeccionEncontrada->fresh()->load(['Lote', 'DistribucionArea']),
            'Sección actualizada exitosamente'
        );
    }

    /**
     * Realizar la eliminación lógica (SoftDelete) de una sección.
     */
    public function EliminarSeccion(int $IdSeccion): JsonResponse
    {
        $SeccionEncontrada = Seccion::find($IdSeccion);

        if (!$SeccionEncontrada) {
            return $this->RespuestaNoEncontrado('La sección solicitada no fue encontrada.');
        }

        $SeccionEncontrada->delete();

        return $this->RespuestaExitosa(
            null,
            'Sección eliminada lógicamente exitosamente'
        );
    }
}
