<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $Roles = [
            [
                'nombre' => 'admin',
                'descripcion' => 'Acceso total a todas las operaciones y configuraciones del sistema.',
            ],
            [
                'nombre' => 'operador',
                'descripcion' => 'Permite registrar y editar datos de la estructura y producción sin permisos de eliminación.',
            ],
            [
                'nombre' => 'consultor',
                'descripcion' => 'Acceso únicamente de lectura para consultas y reportes.',
            ],
        ];

        foreach ($Roles as $RolData) {
            Rol::updateOrCreate(
                ['nombre' => $RolData['nombre']],
                ['descripcion' => $RolData['descripcion']]
            );
        }
    }
}
