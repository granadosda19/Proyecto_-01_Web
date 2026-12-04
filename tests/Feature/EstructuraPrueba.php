<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EstructuraPrueba extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Autenticar un usuario por su correo electrónico para las pruebas.
     */
    private function AutenticarUsuario(string $CorreoElectronico): User
    {
        $Usuario = User::where('email', $CorreoElectronico)->firstOrFail();
        Sanctum::actingAs($Usuario);

        return $Usuario;
    }

    /**
     * Verificar el ciclo completo CRUD y eliminación lógica de Fincas.
     */
    public function test_crud_y_eliminacion_logica_de_fincas(): void
    {
        $this->AutenticarUsuario('admin@pina.local');

        // Crear finca
        $RespuestaCrear = $this->postJson('/api/fincas', [
            'codigo' => 'FIN-TEST-01',
            'nombre' => 'Finca Las Piñas',
            'ubicacion' => 'Sarapiquí, Heredia',
            'area_total_hectareas' => 100.00,
        ]);

        $RespuestaCrear->assertStatus(201)
            ->assertJson([
                'exito' => true,
                'codigo' => 201,
                'datos' => [
                    'codigo' => 'FIN-TEST-01',
                    'nombre' => 'Finca Las Piñas',
                ],
            ]);

        $IdFinca = $RespuestaCrear->json('datos.id');

        // Listar fincas
        $this->getJson('/api/fincas')
            ->assertStatus(200)
            ->assertJsonFragment(['codigo' => 'FIN-TEST-01']);

        // Consultar finca específica
        $this->getJson("/api/fincas/{$IdFinca}")
            ->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'datos' => [
                    'id' => $IdFinca,
                    'area_ocupada_lotes' => 0,
                    'area_disponible' => 100,
                ],
            ]);

        // Actualizar finca
        $this->putJson("/api/fincas/{$IdFinca}", [
            'nombre' => 'Finca Las Piñas Renovada',
            'area_total_hectareas' => 120.00,
        ])->assertStatus(200)
            ->assertJsonPath('datos.nombre', 'Finca Las Piñas Renovada');

        // Eliminación lógica
        $this->deleteJson("/api/fincas/{$IdFinca}")
            ->assertStatus(200)
            ->assertJson(['exito' => true]);

        $this->assertSoftDeleted('fincas', ['id' => $IdFinca]);

        // Ya no debe aparecer al consultar
        $this->getJson("/api/fincas/{$IdFinca}")
            ->assertStatus(404);
    }

    /**
     * Verificar validación de área padre-hijo entre Fincas y Lotes.
     */
    public function test_lotes_no_pueden_superar_area_de_la_finca(): void
    {
        $this->AutenticarUsuario('operador@pina.local');

        $Finca = Finca::create([
            'codigo' => 'FIN-AREA-01',
            'nombre' => 'Finca Control Área',
            'area_total_hectareas' => 50.00,
            'estado' => 'activa',
        ]);

        // Registrar primer lote válido de 30 ha mediante ruta anidada
        $RespuestaLote1 = $this->postJson("/api/fincas/{$Finca->id}/lotes", [
            'codigo' => 'LOT-AREA-01',
            'nombre' => 'Lote Uno',
            'area_total_hectareas' => 30.00,
        ]);

        $RespuestaLote1->assertStatus(201);
        $IdLote1 = $RespuestaLote1->json('datos.id');

        // Intentar registrar segundo lote de 25 ha (30 + 25 = 55 > 50) -> debe fallar 422
        $RespuestaLoteExcedido = $this->postJson("/api/fincas/{$Finca->id}/lotes", [
            'codigo' => 'LOT-AREA-02',
            'nombre' => 'Lote Excedido',
            'area_total_hectareas' => 25.00,
        ]);

        $RespuestaLoteExcedido->assertStatus(422)
            ->assertJsonStructure(['exito', 'mensaje', 'codigo', 'errores' => ['area_total_hectareas']]);

        // Intentar reducir el área de la finca por debajo de 30 ha -> debe fallar 422
        $this->patchJson("/api/fincas/{$Finca->id}", [
            'area_total_hectareas' => 20.00,
        ])->assertStatus(422);

        // Registrar segundo lote válido con las 20 ha exactas restantes
        $this->postJson('/api/lotes', [
            'finca_id' => $Finca->id,
            'codigo' => 'LOT-AREA-02',
            'nombre' => 'Lote Dos Exacto',
            'area_total_hectareas' => 20.00,
        ])->assertStatus(201);

        // Consultar lotes de la finca
        $this->getJson("/api/fincas/{$Finca->id}/lotes")
            ->assertStatus(200)
            ->assertJsonCount(2, 'datos');

        // Intentar actualizar Lote 1 a 35 ha (35 + 20 = 55 > 50) -> debe fallar 422
        $this->putJson("/api/lotes/{$IdLote1}", [
            'area_total_hectareas' => 35.00,
        ])->assertStatus(422);
    }

    /**
     * Verificar CRUD de Secciones, validación contra el lote padre, filtro por condición y áreas del lote.
     */
    public function test_secciones_validan_area_del_lote_y_condicion_productiva(): void
    {
        $this->AutenticarUsuario('admin@pina.local');

        $Finca = Finca::create([
            'codigo' => 'FIN-SEC-01',
            'nombre' => 'Finca Secciones',
            'area_total_hectareas' => 100.00,
            'estado' => 'activa',
        ]);

        $Lote = Lote::create([
            'finca_id' => $Finca->id,
            'codigo' => 'LOT-SEC-01',
            'nombre' => 'Lote Secciones',
            'area_total_hectareas' => 40.00,
            'estado' => 'activo',
        ]);

        // No se puede registrar sección en_produccion sin área sembrada
        $this->postJson('/api/secciones', [
            'lote_id' => $Lote->id,
            'codigo' => 'SEC-INVALIDA',
            'nombre' => 'Sección Inválida',
            'area_total_hectareas' => 10.00,
            'estado_utilizacion' => 'en_produccion',
        ])->assertStatus(422);

        // Registrar sección válida de 25 ha
        $RespuestaSeccion1 = $this->postJson('/api/secciones', [
            'lote_id' => $Lote->id,
            'codigo' => 'SEC-TEST-01',
            'nombre' => 'Sección Uno',
            'area_total_hectareas' => 25.00,
        ]);

        $RespuestaSeccion1->assertStatus(201)
            ->assertJsonPath('datos.distribucion_area.area_disponible', '25.00');

        $IdSeccion1 = $RespuestaSeccion1->json('datos.id');

        // Intentar registrar sección de 20 ha (25 + 20 = 45 > 40) -> 422
        $this->postJson('/api/secciones', [
            'lote_id' => $Lote->id,
            'codigo' => 'SEC-TEST-02',
            'nombre' => 'Sección Excedida',
            'area_total_hectareas' => 20.00,
        ])->assertStatus(422);

        // No permitir reducir el área del lote por debajo de las 25 ha de su sección
        $this->patchJson("/api/lotes/{$Lote->id}", [
            'area_total_hectareas' => 20.00,
        ])->assertStatus(422);

        // Consultar secciones del lote
        $this->getJson("/api/lotes/{$Lote->id}/secciones")
            ->assertStatus(200)
            ->assertJsonCount(1, 'datos');

        // Consultar resumen de áreas del lote
        $this->getJson("/api/lotes/{$Lote->id}/areas")
            ->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'datos' => [
                    'lote_id' => $Lote->id,
                    'area_total_hectareas' => 40,
                    'area_asignada_secciones' => 25,
                    'area_libre_sin_asignar' => 15,
                ],
            ]);

        // Filtrar secciones por condición en_produccion (SEC-001 del seeder tiene área sembrada; SEC-TEST-01 no)
        $RespuestaFiltro = $this->getJson('/api/secciones?condicion=en_produccion');
        $RespuestaFiltro->assertStatus(200)
            ->assertJsonFragment(['codigo' => 'SEC-001'])
            ->assertJsonMissing(['codigo' => 'SEC-TEST-01']);

        // Eliminación lógica de sección
        $this->deleteJson("/api/secciones/{$IdSeccion1}")
            ->assertStatus(200);

        $this->assertSoftDeleted('secciones', ['id' => $IdSeccion1]);
    }

    /**
     * Verificar que los permisos por rol se aplican correctamente en el módulo de estructura.
     */
    public function test_permisos_por_rol_en_estructura(): void
    {
        // Consultor solo puede leer
        $this->AutenticarUsuario('consultor@pina.local');

        $this->getJson('/api/fincas')->assertStatus(200);
        $this->postJson('/api/fincas', [
            'codigo' => 'FIN-DENEGADA',
            'nombre' => 'No Permitida',
            'area_total_hectareas' => 10,
        ])->assertStatus(403);

        // Operador puede crear pero NO eliminar
        $this->AutenticarUsuario('operador@pina.local');
        $Finca = Finca::first();

        $this->deleteJson("/api/fincas/{$Finca->id}")->assertStatus(403);
    }
}
