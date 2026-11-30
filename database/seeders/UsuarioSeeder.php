<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $RolAdmin = Rol::where('nombre', 'admin')->first();
        $RolOperador = Rol::where('nombre', 'operador')->first();
        $RolConsultor = Rol::where('nombre', 'consultor')->first();

        // Usuario Administrador
        User::updateOrCreate(
            ['email' => 'admin@pina.local'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('admin123'),
                'rol_id' => $RolAdmin?->id,
            ]
        );

        // Usuario Operador
        User::updateOrCreate(
            ['email' => 'operador@pina.local'],
            [
                'name' => 'Operador',
                'password' => Hash::make('operador123'),
                'rol_id' => $RolOperador?->id,
            ]
        );

        // Usuario Consultor
        User::updateOrCreate(
            ['email' => 'consultor@pina.local'],
            [
                'name' => 'Consultor',
                'password' => Hash::make('consultor123'),
                'rol_id' => $RolConsultor?->id,
            ]
        );
    }
}
