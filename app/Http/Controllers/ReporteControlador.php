<?php

namespace App\Http\Controllers;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReporteControlador extends ControladorBase
{
    /**
     * Obtener el resumen productivo y catastral consolidado de una finca específica.
     */
    public function ObtenerResumenFinca(int $IdFinca): JsonResponse
    {
        $FincaEncontrada = Finca::with([
            'Lotes.Secciones.DistribucionArea',
            'Lotes.Secciones.UnidadesProductivas.EtapaActual.EtapaProductiva',
        ])->find($IdFinca);

        if (! $FincaEncontrada) {
            return $this->RespuestaNoEncontrado('La finca solicitada no fue encontrada.');
        }

        $ListaDeLotes = $FincaEncontrada->Lotes;
        $ListaDeSecciones = $ListaDeLotes->flatMap(fn (Lote $Lote) => $Lote->Secciones);
        $ListaDeUnidades = $ListaDeSecciones->flatMap(fn (Seccion $Seccion) => $Seccion->UnidadesProductivas);

        $TotalesDistribucion = $this->AcumularDistribucionDeSecciones($ListaDeSecciones);
        $AreaTotalFinca = round((float) $FincaEncontrada->area_total_hectareas, 2);
        $AreaOcupadaLotes = round((float) $ListaDeLotes->sum('area_total_hectareas'), 2);
        $AreaAsignadaSecciones = round((float) $ListaDeSecciones->sum('area_total_hectareas'), 2);
        $AreaUnidadesProductivas = round((float) $ListaDeUnidades->sum('area_hectareas'), 2);

        $PorcentajeSiembra = $AreaTotalFinca > 0
            ? round(($TotalesDistribucion['area_sembrada'] / $AreaTotalFinca) * 100, 2)
            : 0.0;

        $ProduccionPorEtapa = $this->ConstruirProduccionPorEtapa($FincaEncontrada->id, true);

        $ResumenFinca = [
            'finca' => [
                'id' => $FincaEncontrada->id,
                'codigo' => $FincaEncontrada->codigo,
                'nombre' => $FincaEncontrada->nombre,
                'ubicacion' => $FincaEncontrada->ubicacion,
                'estado' => $FincaEncontrada->estado,
                'area_total_hectareas' => $AreaTotalFinca,
            ],
            'estructura' => [
                'cantidad_lotes' => $ListaDeLotes->count(),
                'cantidad_secciones' => $ListaDeSecciones->count(),
                'cantidad_unidades_productivas' => $ListaDeUnidades->count(),
                'area_ocupada_lotes' => $AreaOcupadaLotes,
                'area_libre_finca' => round(max(0, $AreaTotalFinca - $AreaOcupadaLotes), 2),
                'area_asignada_secciones' => $AreaAsignadaSecciones,
                'area_unidades_productivas' => $AreaUnidadesProductivas,
            ],
            'distribucion_areas' => [
                'area_sin_preparar' => $TotalesDistribucion['area_sin_preparar'],
                'area_preparada' => $TotalesDistribucion['area_preparada'],
                'area_sembrada' => $TotalesDistribucion['area_sembrada'],
                'area_disponible' => $TotalesDistribucion['area_disponible'],
                'area_clasificada_total' => $TotalesDistribucion['area_clasificada_total'],
                'porcentaje_siembra' => $PorcentajeSiembra,
            ],
            'produccion_por_etapa' => $ProduccionPorEtapa['etapas'],
        ];

        return $this->RespuestaExitosa(
            $ResumenFinca,
            'Resumen productivo de la finca obtenido exitosamente.'
        );
    }

    /**
     * Obtener el consolidado de áreas agrupado por finca.
     */
    public function ObtenerAreasPorFinca(Request $Peticion): JsonResponse
    {
        $ConsultaFincas = Finca::with(['Lotes.Secciones.DistribucionArea'])->orderBy('id');

        if ($Peticion->filled('finca_id')) {
            $ConsultaFincas->where('id', $Peticion->integer('finca_id'));
        }

        if ($Peticion->filled('estado')) {
            $ConsultaFincas->where('estado', $Peticion->string('estado')->toString());
        }

        $ListaDeFincas = $ConsultaFincas->get();

        $ReporteFincas = $ListaDeFincas->map(function (Finca $Finca) {
            $ListaDeLotes = $Finca->Lotes;
            $ListaDeSecciones = $ListaDeLotes->flatMap(fn (Lote $Lote) => $Lote->Secciones);
            $Distribucion = $this->AcumularDistribucionDeSecciones($ListaDeSecciones);
            $AreaTotalFinca = round((float) $Finca->area_total_hectareas, 2);
            $AreaOcupadaLotes = round((float) $ListaDeLotes->sum('area_total_hectareas'), 2);

            return [
                'finca_id' => $Finca->id,
                'codigo' => $Finca->codigo,
                'nombre' => $Finca->nombre,
                'estado' => $Finca->estado,
                'area_total_hectareas' => $AreaTotalFinca,
                'cantidad_lotes' => $ListaDeLotes->count(),
                'cantidad_secciones' => $ListaDeSecciones->count(),
                'area_ocupada_lotes' => $AreaOcupadaLotes,
                'area_asignada_secciones' => round((float) $ListaDeSecciones->sum('area_total_hectareas'), 2),
                'area_sin_preparar' => $Distribucion['area_sin_preparar'],
                'area_preparada' => $Distribucion['area_preparada'],
                'area_sembrada' => $Distribucion['area_sembrada'],
                'area_disponible' => $Distribucion['area_disponible'],
                'area_clasificada_total' => $Distribucion['area_clasificada_total'],
            ];
        })->values();

        $DatosRespuesta = [
            'cantidad_fincas' => $ReporteFincas->count(),
            'fincas' => $ReporteFincas,
        ];

        return $this->RespuestaExitosa(
            $DatosRespuesta,
            'Reporte de áreas por finca obtenido exitosamente.'
        );
    }

    /**
     * Obtener la distribución de áreas agrupada por lote.
     */
    public function ObtenerAreasPorLote(Request $Peticion): JsonResponse
    {
        $ConsultaLotes = Lote::with(['Finca', 'Secciones.DistribucionArea'])
            ->whereHas('Finca')
            ->orderBy('id');

        if ($Peticion->filled('finca_id')) {
            $ConsultaLotes->where('finca_id', $Peticion->integer('finca_id'));
        }

        if ($Peticion->filled('estado')) {
            $ConsultaLotes->where('estado', $Peticion->string('estado')->toString());
        }

        $ListaDeLotes = $ConsultaLotes->get();

        $ReporteLotes = $ListaDeLotes->map(function (Lote $Lote) {
            $ListaDeSecciones = $Lote->Secciones;
            $Distribucion = $this->AcumularDistribucionDeSecciones($ListaDeSecciones);
            $AreaTotalLote = round((float) $Lote->area_total_hectareas, 2);
            $AreaAsignadaSecciones = round((float) $ListaDeSecciones->sum('area_total_hectareas'), 2);

            return [
                'lote_id' => $Lote->id,
                'codigo' => $Lote->codigo,
                'nombre' => $Lote->nombre,
                'estado' => $Lote->estado,
                'finca_id' => $Lote->finca_id,
                'codigo_finca' => $Lote->Finca?->codigo,
                'nombre_finca' => $Lote->Finca?->nombre,
                'area_total_hectareas' => $AreaTotalLote,
                'cantidad_secciones' => $ListaDeSecciones->count(),
                'area_asignada_secciones' => $AreaAsignadaSecciones,
                'area_libre_lote' => round(max(0, $AreaTotalLote - $AreaAsignadaSecciones), 2),
                'area_sin_preparar' => $Distribucion['area_sin_preparar'],
                'area_preparada' => $Distribucion['area_preparada'],
                'area_sembrada' => $Distribucion['area_sembrada'],
                'area_disponible' => $Distribucion['area_disponible'],
                'area_clasificada_total' => $Distribucion['area_clasificada_total'],
            ];
        })->values();

        $DatosRespuesta = [
            'cantidad_lotes' => $ReporteLotes->count(),
            'lotes' => $ReporteLotes,
        ];

        return $this->RespuestaExitosa(
            $DatosRespuesta,
            'Reporte de áreas por lote obtenido exitosamente.'
        );
    }

    /**
     * Obtener la distribución detallada de áreas por sección.
     */
    public function ObtenerAreasPorSeccion(Request $Peticion): JsonResponse
    {
        $ConsultaSecciones = Seccion::with(['Lote.Finca', 'DistribucionArea', 'UnidadesProductivas'])
            ->whereHas('Lote.Finca')
            ->orderBy('id');

        if ($Peticion->filled('lote_id')) {
            $ConsultaSecciones->where('lote_id', $Peticion->integer('lote_id'));
        }

        if ($Peticion->filled('finca_id')) {
            $IdFincaFiltro = $Peticion->integer('finca_id');
            $ConsultaSecciones->whereHas('Lote', function ($ConsultaLote) use ($IdFincaFiltro) {
                $ConsultaLote->where('finca_id', $IdFincaFiltro);
            });
        }

        if ($Peticion->filled('condicion')) {
            $CondicionFiltro = strtolower(trim($Peticion->string('condicion')->toString()));

            if ($CondicionFiltro === 'en_produccion' || $CondicionFiltro === 'sembrada') {
                $ConsultaSecciones->whereHas('DistribucionArea', function ($ConsultaArea) {
                    $ConsultaArea->where('area_sembrada', '>', 0);
                });
            } elseif ($CondicionFiltro === 'en_preparacion' || $CondicionFiltro === 'preparada') {
                $ConsultaSecciones->whereHas('DistribucionArea', function ($ConsultaArea) {
                    $ConsultaArea->where('area_preparada', '>', 0);
                });
            } elseif ($CondicionFiltro === 'sin_preparar') {
                $ConsultaSecciones->whereHas('DistribucionArea', function ($ConsultaArea) {
                    $ConsultaArea->where('area_sin_preparar', '>', 0);
                });
            } elseif ($CondicionFiltro === 'disponible') {
                $ConsultaSecciones->whereHas('DistribucionArea', function ($ConsultaArea) {
                    $ConsultaArea->where('area_disponible', '>', 0);
                });
            }
        }

        $ListaDeSecciones = $ConsultaSecciones->get();

        $ReporteSecciones = $ListaDeSecciones->map(function (Seccion $Seccion) {
            $Distribucion = $Seccion->DistribucionArea;
            $AreaSinPreparar = round((float) ($Distribucion?->area_sin_preparar ?? 0), 2);
            $AreaPreparada = round((float) ($Distribucion?->area_preparada ?? 0), 2);
            $AreaSembrada = round((float) ($Distribucion?->area_sembrada ?? 0), 2);
            $AreaDisponible = round((float) ($Distribucion?->area_disponible ?? 0), 2);
            $AreaClasificada = round($AreaSinPreparar + $AreaPreparada + $AreaSembrada + $AreaDisponible, 2);

            return [
                'seccion_id' => $Seccion->id,
                'codigo' => $Seccion->codigo,
                'nombre' => $Seccion->nombre,
                'estado_utilizacion' => $Seccion->estado_utilizacion,
                'lote_id' => $Seccion->lote_id,
                'codigo_lote' => $Seccion->Lote?->codigo,
                'nombre_lote' => $Seccion->Lote?->nombre,
                'finca_id' => $Seccion->Lote?->finca_id,
                'codigo_finca' => $Seccion->Lote?->Finca?->codigo,
                'nombre_finca' => $Seccion->Lote?->Finca?->nombre,
                'area_total_hectareas' => round((float) $Seccion->area_total_hectareas, 2),
                'area_sin_preparar' => $AreaSinPreparar,
                'area_preparada' => $AreaPreparada,
                'area_sembrada' => $AreaSembrada,
                'area_disponible' => $AreaDisponible,
                'area_clasificada_total' => $AreaClasificada,
                'cantidad_unidades_productivas' => $Seccion->UnidadesProductivas->count(),
                'area_unidades_productivas' => round((float) $Seccion->UnidadesProductivas->sum('area_hectareas'), 2),
            ];
        })->values();

        $DatosRespuesta = [
            'cantidad_secciones' => $ReporteSecciones->count(),
            'secciones' => $ReporteSecciones,
        ];

        return $this->RespuestaExitosa(
            $DatosRespuesta,
            'Reporte de áreas por sección obtenido exitosamente.'
        );
    }

    /**
     * Obtener los totales globales de hectáreas preparadas, sembradas, pendientes de preparación y disponibles.
     */
    public function ObtenerTotalesGenerales(Request $Peticion): JsonResponse
    {
        $ConsultaFincas = Finca::with([
            'Lotes.Secciones.DistribucionArea',
            'Lotes.Secciones.UnidadesProductivas',
        ]);

        if ($Peticion->filled('finca_id')) {
            $ConsultaFincas->where('id', $Peticion->integer('finca_id'));
        }

        $ListaDeFincas = $ConsultaFincas->get();
        $ListaDeLotes = $ListaDeFincas->flatMap(fn (Finca $Finca) => $Finca->Lotes);
        $ListaDeSecciones = $ListaDeLotes->flatMap(fn (Lote $Lote) => $Lote->Secciones);
        $ListaDeUnidades = $ListaDeSecciones->flatMap(fn (Seccion $Seccion) => $Seccion->UnidadesProductivas);

        $Distribucion = $this->AcumularDistribucionDeSecciones($ListaDeSecciones);

        $Totales = [
            'cantidad_fincas' => $ListaDeFincas->count(),
            'cantidad_lotes' => $ListaDeLotes->count(),
            'cantidad_secciones' => $ListaDeSecciones->count(),
            'cantidad_unidades_productivas' => $ListaDeUnidades->count(),
            'area_total_fincas_hectareas' => round((float) $ListaDeFincas->sum('area_total_hectareas'), 2),
            'area_total_lotes_hectareas' => round((float) $ListaDeLotes->sum('area_total_hectareas'), 2),
            'area_total_secciones_hectareas' => round((float) $ListaDeSecciones->sum('area_total_hectareas'), 2),
            'area_sin_preparar_hectareas' => $Distribucion['area_sin_preparar'],
            'area_preparada_hectareas' => $Distribucion['area_preparada'],
            'area_sembrada_hectareas' => $Distribucion['area_sembrada'],
            'area_disponible_hectareas' => $Distribucion['area_disponible'],
            'area_clasificada_total_hectareas' => $Distribucion['area_clasificada_total'],
            'area_unidades_productivas_hectareas' => round((float) $ListaDeUnidades->sum('area_hectareas'), 2),
        ];

        return $this->RespuestaExitosa(
            $Totales,
            'Totales generales de áreas obtenidos exitosamente.'
        );
    }

    /**
     * Obtener la cantidad de secciones y el área sembrada agrupadas por etapa productiva vigente.
     */
    public function ObtenerProduccionPorEtapa(Request $Peticion): JsonResponse
    {
        $IdFincaFiltro = $Peticion->filled('finca_id') ? $Peticion->integer('finca_id') : null;
        $SoloConProduccion = $Peticion->boolean('solo_con_produccion', false);

        $DatosProduccion = $this->ConstruirProduccionPorEtapa($IdFincaFiltro, $SoloConProduccion);

        return $this->RespuestaExitosa(
            $DatosProduccion,
            'Reporte de producción por etapa obtenido exitosamente.'
        );
    }

    /**
     * Acumular las cuatro categorías de superficie de una colección de secciones sin duplicar áreas.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Seccion>  $ListaDeSecciones
     * @return array<string, float>
     */
    private function AcumularDistribucionDeSecciones($ListaDeSecciones): array
    {
        $AreaSinPreparar = 0.0;
        $AreaPreparada = 0.0;
        $AreaSembrada = 0.0;
        $AreaDisponible = 0.0;

        foreach ($ListaDeSecciones as $SeccionActual) {
            $Distribucion = $SeccionActual->DistribucionArea;

            if (! $Distribucion) {
                continue;
            }

            $AreaSinPreparar += (float) $Distribucion->area_sin_preparar;
            $AreaPreparada += (float) $Distribucion->area_preparada;
            $AreaSembrada += (float) $Distribucion->area_sembrada;
            $AreaDisponible += (float) $Distribucion->area_disponible;
        }

        $AreaSinPreparar = round($AreaSinPreparar, 2);
        $AreaPreparada = round($AreaPreparada, 2);
        $AreaSembrada = round($AreaSembrada, 2);
        $AreaDisponible = round($AreaDisponible, 2);

        return [
            'area_sin_preparar' => $AreaSinPreparar,
            'area_preparada' => $AreaPreparada,
            'area_sembrada' => $AreaSembrada,
            'area_disponible' => $AreaDisponible,
            'area_clasificada_total' => round($AreaSinPreparar + $AreaPreparada + $AreaSembrada + $AreaDisponible, 2),
        ];
    }

    /**
     * Construir el consolidado de secciones y área sembrada por etapa productiva vigente.
     *
     * @return array<string, mixed>
     */
    private function ConstruirProduccionPorEtapa(?int $IdFincaFiltro = null, bool $SoloConProduccion = false): array
    {
        $CatalogoEtapas = EtapaProductiva::orderBy('orden_secuencial')->orderBy('id')->get();

        $ConsultaHistoriales = HistorialEtapa::with(['UnidadProductiva.Seccion.Lote.Finca', 'UnidadProductiva.Seccion.DistribucionArea'])
            ->whereNull('fecha_fin')
            ->where('estado_registro', 'vigente')
            ->whereHas('UnidadProductiva', function ($ConsultaUnidad) use ($IdFincaFiltro) {
                $ConsultaUnidad->where('area_hectareas', '>', 0)
                    ->whereHas('Seccion', function ($ConsultaSeccion) use ($IdFincaFiltro) {
                        $ConsultaSeccion->whereHas('DistribucionArea', function ($ConsultaArea) {
                            $ConsultaArea->where('area_sembrada', '>', 0);
                        })->whereHas('Lote', function ($ConsultaLote) use ($IdFincaFiltro) {
                            $ConsultaLote->whereHas('Finca');
                            if ($IdFincaFiltro !== null) {
                                $ConsultaLote->where('finca_id', $IdFincaFiltro);
                            }
                        });
                    });
            });

        $HistorialesVigentes = $ConsultaHistoriales->get();
        $HistorialesPorEtapa = $HistorialesVigentes->groupBy('etapa_productiva_id');

        $SeccionesGlobales = collect();
        $TotalUnidades = 0;
        $TotalAreaSembrada = 0.0;

        $DetalleEtapas = $CatalogoEtapas->map(function (EtapaProductiva $Etapa) use (
            $HistorialesPorEtapa,
            &$SeccionesGlobales,
            &$TotalUnidades,
            &$TotalAreaSembrada
        ) {
            $RegistrosEtapa = $HistorialesPorEtapa->get($Etapa->id, collect());
            $UnidadesUnicas = $RegistrosEtapa
                ->pluck('UnidadProductiva')
                ->filter()
                ->unique('id');

            $SeccionesUnicas = $UnidadesUnicas->pluck('seccion_id')->unique();
            $AreaEtapa = round((float) $UnidadesUnicas->sum('area_hectareas'), 2);

            $SeccionesGlobales = $SeccionesGlobales->merge($SeccionesUnicas)->unique();
            $TotalUnidades += $UnidadesUnicas->count();
            $TotalAreaSembrada += $AreaEtapa;

            return [
                'etapa_productiva_id' => $Etapa->id,
                'nombre' => $Etapa->nombre,
                'orden_secuencial' => $Etapa->orden_secuencial,
                'activo' => (bool) $Etapa->activo,
                'cantidad_secciones' => $SeccionesUnicas->count(),
                'cantidad_unidades_productivas' => $UnidadesUnicas->count(),
                'area_sembrada_hectareas' => $AreaEtapa,
            ];
        });

        if ($SoloConProduccion) {
            $DetalleEtapas = $DetalleEtapas->filter(
                fn (array $FilaEtapa) => $FilaEtapa['cantidad_unidades_productivas'] > 0
            );
        }

        return [
            'etapas' => $DetalleEtapas->values(),
            'totales' => [
                'total_secciones_en_produccion' => $SeccionesGlobales->count(),
                'total_unidades_productivas' => $TotalUnidades,
                'total_area_sembrada_hectareas' => round($TotalAreaSembrada, 2),
            ],
        ];
    }
}
