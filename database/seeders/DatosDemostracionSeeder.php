<?php

namespace Database\Seeders;

use App\Models\DistribucionArea;
use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Seeder;

class DatosDemostracionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Finca de demostración
        $Finca = Finca::updateOrCreate(
            ['codigo' => 'FIN-001'],
            [
                'nombre' => 'Finca Monte Líbano',
                'ubicacion' => 'Pital de San Carlos, Alajuela, Costa Rica',
                'area_total_hectareas' => 150.00,
                'estado' => 'activa',
                'fecha_registro' => now(),
            ]
        );

        // Lote 1
        $Lote1 = Lote::updateOrCreate(
            ['codigo' => 'LOT-001'],
            [
                'finca_id' => $Finca->id,
                'nombre' => 'Lote Norte - Bloque A',
                'area_total_hectareas' => 60.00,
                'estado' => 'activo',
            ]
        );

        // Lote 2
        $Lote2 = Lote::updateOrCreate(
            ['codigo' => 'LOT-002'],
            [
                'finca_id' => $Finca->id,
                'nombre' => 'Lote Sur - Bloque B',
                'area_total_hectareas' => 40.00,
                'estado' => 'activo',
            ]
        );

        // Sección 1 del Lote 1 (Sembrada y con Unidad Productiva)
        $Seccion1 = Seccion::updateOrCreate(
            ['codigo' => 'SEC-001'],
            [
                'lote_id' => $Lote1->id,
                'nombre' => 'Sección A1 Piña Dorada',
                'area_total_hectareas' => 25.00,
                'estado_utilizacion' => 'en_produccion',
                'fecha_registro' => now(),
            ]
        );

        DistribucionArea::updateOrCreate(
            ['seccion_id' => $Seccion1->id],
            [
                'area_sin_preparar' => 2.00,
                'area_preparada' => 3.00,
                'area_sembrada' => 18.00,
                'area_disponible' => 2.00,
            ]
        );

        // Sección 2 del Lote 1 (En preparación)
        $Seccion2 = Seccion::updateOrCreate(
            ['codigo' => 'SEC-002'],
            [
                'lote_id' => $Lote1->id,
                'nombre' => 'Sección A2 Preparación Suelos',
                'area_total_hectareas' => 20.00,
                'estado_utilizacion' => 'en_preparacion',
                'fecha_registro' => now(),
            ]
        );

        DistribucionArea::updateOrCreate(
            ['seccion_id' => $Seccion2->id],
            [
                'area_sin_preparar' => 5.00,
                'area_preparada' => 10.00,
                'area_sembrada' => 0.00,
                'area_disponible' => 5.00,
            ]
        );

        // Unidad Productiva en Sección 1
        $UnidadProd1 = UnidadProductiva::updateOrCreate(
            ['codigo' => 'UP-001'],
            [
                'seccion_id' => $Seccion1->id,
                'area_hectareas' => 15.00,
                'fecha_siembra' => now()->subMonths(4)->toDateString(),
                'estado' => 'activa',
            ]
        );

        // Etapas para el historial
        $EtapaSiembra = EtapaProductiva::where('nombre', 'Siembra')->first();
        $EtapaDesarrollo = EtapaProductiva::where('nombre', 'Desarrollo vegetativo')->first();

        if ($EtapaSiembra && $EtapaDesarrollo) {
            // Historial pasado: Siembra cerrada
            HistorialEtapa::updateOrCreate(
                [
                    'unidad_productiva_id' => $UnidadProd1->id,
                    'etapa_productiva_id' => $EtapaSiembra->id,
                ],
                [
                    'fecha_inicio' => now()->subMonths(4)->toDateString(),
                    'fecha_fin' => now()->subMonths(3)->toDateString(),
                    'observaciones' => 'Siembra manual completada con éxito y prendimiento del 98%.',
                    'estado_registro' => 'cerrado',
                ]
            );

            // Historial actual: Desarrollo vegetativo vigente
            HistorialEtapa::updateOrCreate(
                [
                    'unidad_productiva_id' => $UnidadProd1->id,
                    'etapa_productiva_id' => $EtapaDesarrollo->id,
                ],
                [
                    'fecha_inicio' => now()->subMonths(3)->toDateString(),
                    'fecha_fin' => null,
                    'observaciones' => 'Fase de crecimiento vegetativo con fertilización foliar balanceada.',
                    'estado_registro' => 'vigente',
                ]
            );
        }
    }
}
