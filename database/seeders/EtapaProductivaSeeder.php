<?php

namespace Database\Seeders;

use App\Models\EtapaProductiva;
use Illuminate\Database\Seeder;

class EtapaProductivaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $Etapas = [
            [
                'nombre' => 'Preparación del terreno',
                'descripcion' => 'Acondicionamiento físico y químico del suelo para preparar la plantación.',
                'orden_secuencial' => 1,
            ],
            [
                'nombre' => 'Siembra',
                'descripcion' => 'Colocación y establecimiento de los hijos o hijuelos de piña en el terreno preparado.',
                'orden_secuencial' => 2,
            ],
            [
                'nombre' => 'Desarrollo vegetativo',
                'descripcion' => 'Crecimiento de hojas, raíces y fortalecimiento de la biomasa de la planta.',
                'orden_secuencial' => 3,
            ],
            [
                'nombre' => 'Inducción floral',
                'descripcion' => 'Aplicación de reguladores para inducir la floración uniforme de la plantación.',
                'orden_secuencial' => 4,
            ],
            [
                'nombre' => 'Floración',
                'descripcion' => 'Aparición y apertura de las flores en la inflorescencia cónica.',
                'orden_secuencial' => 5,
            ],
            [
                'nombre' => 'Desarrollo del fruto',
                'descripcion' => 'Crecimiento y engrosamiento del fruto de piña tras el cuajado.',
                'orden_secuencial' => 6,
            ],
            [
                'nombre' => 'Maduración',
                'descripcion' => 'Cambio de coloración, incremento de azúcares y consistencia óptima del fruto.',
                'orden_secuencial' => 7,
            ],
            [
                'nombre' => 'Cosecha',
                'descripcion' => 'Corte, recolección y transporte de la fruta hacia la planta empacadora.',
                'orden_secuencial' => 8,
            ],
            [
                'nombre' => 'Renovación o preparación para un nuevo ciclo',
                'descripcion' => 'Eliminación de residuos de cosecha, triturado y labores para el siguiente ciclo productivo.',
                'orden_secuencial' => 9,
            ],
        ];

        foreach ($Etapas as $EtapaData) {
            EtapaProductiva::updateOrCreate(
                ['nombre' => $EtapaData['nombre']],
                [
                    'descripcion' => $EtapaData['descripcion'],
                    'orden_secuencial' => $EtapaData['orden_secuencial'],
                    'activo' => true,
                ]
            );
        }
    }
}
