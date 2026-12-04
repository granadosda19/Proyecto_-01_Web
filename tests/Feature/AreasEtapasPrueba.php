<?php

namespace Tests\Feature;

use App\Models\DistribucionArea;
use App\Models\EtapaProductiva;
use App\Models\HistorialEtapa;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AreasEtapasPrueba extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Autenticar la petición como administrador.
     */
    private function AutenticarComoAdministrador(): void
    {
        $UsuarioAdmin = User::where('email', 'admin@pina.local')->first();
        Sanctum::actingAs($UsuarioAdmin);
    }

    /**
     * Obtener una sección de demostración por su código.
     */
    private function ObtenerSeccion(string $Codigo): Seccion
    {
        return Seccion::where('codigo', $Codigo)->firstOrFail();
    }

    /**
     * Verificar la consulta de la distribución de áreas de una sección.
     */
    public function test_consulta_de_areas_devuelve_distribucion_y_totales(): void
    {
        $this->AutenticarComoAdministrador();
        $Seccion = $this->ObtenerSeccion('SEC-001');

        $Respuesta = $this->getJson('/api/secciones/'.$Seccion->id.'/areas');

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'codigo' => 200,
                'datos' => [
                    'seccion_id' => $Seccion->id,
                    'area_total_hectareas' => 25,
                    'area_sembrada' => 18,
                    'suma_clasificada' => 25,
                    'area_libre' => 0,
                ],
            ]);
    }

    /**
     * Verificar que la suma de áreas clasificadas no puede superar el área total de la sección.
     */
    public function test_actualizacion_de_areas_falla_si_la_suma_supera_el_area_total(): void
    {
        $this->AutenticarComoAdministrador();
        $Seccion = $this->ObtenerSeccion('SEC-001');

        $Respuesta = $this->patchJson('/api/secciones/'.$Seccion->id.'/areas', [
            'area_sin_preparar' => 10,
            'area_preparada' => 10,
            'area_sembrada' => 10,
            'area_disponible' => 10,
        ]);

        $Respuesta->assertStatus(422)
            ->assertJson([
                'exito' => false,
                'codigo' => 422,
            ]);
    }

    /**
     * Verificar la actualización exitosa de la distribución de áreas dentro del límite permitido.
     */
    public function test_actualizacion_de_areas_exitosa(): void
    {
        $this->AutenticarComoAdministrador();
        $Seccion = $this->ObtenerSeccion('SEC-001');

        $Respuesta = $this->patchJson('/api/secciones/'.$Seccion->id.'/areas', [
            'area_sin_preparar' => 1,
            'area_preparada' => 2,
            'area_sembrada' => 18,
            'area_disponible' => 4,
        ]);

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'codigo' => 200,
                'datos' => [
                    'area_sin_preparar' => 1,
                    'area_preparada' => 2,
                    'area_sembrada' => 18,
                    'area_disponible' => 4,
                    'suma_clasificada' => 25,
                ],
            ]);

        $this->assertDatabaseHas('distribucion_areas', [
            'seccion_id' => $Seccion->id,
            'area_sin_preparar' => 1.00,
            'area_preparada' => 2.00,
            'area_sembrada' => 18.00,
            'area_disponible' => 4.00,
        ]);
    }

    /**
     * Verificar que el área sembrada no puede quedar por debajo de la suma de las unidades productivas.
     */
    public function test_actualizacion_de_areas_no_permite_sembrada_menor_que_unidades_productivas(): void
    {
        $this->AutenticarComoAdministrador();
        $Seccion = $this->ObtenerSeccion('SEC-001');

        $Respuesta = $this->patchJson('/api/secciones/'.$Seccion->id.'/areas', [
            'area_sin_preparar' => 10,
            'area_preparada' => 5,
            'area_sembrada' => 5,
            'area_disponible' => 5,
        ]);

        $Respuesta->assertStatus(422)
            ->assertJson([
                'exito' => false,
                'codigo' => 422,
            ]);
    }

    /**
     * Verificar que una sección sin área sembrada deja de estar en producción al actualizar áreas.
     */
    public function test_seccion_sin_area_sembrada_no_permanece_en_produccion(): void
    {
        $this->AutenticarComoAdministrador();
        $Lote = Lote::where('codigo', 'LOT-001')->firstOrFail();

        $Seccion = Seccion::create([
            'lote_id' => $Lote->id,
            'codigo' => 'SEC-TEST-PROD',
            'nombre' => 'Sección de prueba en producción',
            'area_total_hectareas' => 10,
            'estado_utilizacion' => 'en_produccion',
            'fecha_registro' => now(),
        ]);

        DistribucionArea::create([
            'seccion_id' => $Seccion->id,
            'area_sin_preparar' => 0,
            'area_preparada' => 0,
            'area_sembrada' => 0,
            'area_disponible' => 10,
        ]);

        $Respuesta = $this->patchJson('/api/secciones/'.$Seccion->id.'/areas', [
            'area_sin_preparar' => 2,
            'area_preparada' => 3,
            'area_sembrada' => 0,
            'area_disponible' => 5,
        ]);

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'datos' => [
                    'area_sembrada' => 0,
                    'estado_utilizacion' => 'en_preparacion',
                ],
            ]);
    }

    /**
     * Verificar que el catálogo de etapas productivas lista las nueve etapas iniciales.
     */
    public function test_catalogo_de_etapas_lista_las_nueve_etapas(): void
    {
        $this->AutenticarComoAdministrador();

        $Respuesta = $this->getJson('/api/etapas-productivas');

        $Respuesta->assertStatus(200)
            ->assertJson(['exito' => true, 'codigo' => 200])
            ->assertJsonCount(9, 'datos');
    }

    /**
     * Verificar el registro de una etapa productiva nueva.
     */
    public function test_registrar_etapa_productiva(): void
    {
        $this->AutenticarComoAdministrador();

        $Respuesta = $this->postJson('/api/etapas-productivas', [
            'nombre' => 'Etapa de prueba',
            'descripcion' => 'Etapa creada para validar el catálogo administrable.',
            'orden_secuencial' => 10,
            'activo' => true,
        ]);

        $Respuesta->assertStatus(201)
            ->assertJson([
                'exito' => true,
                'codigo' => 201,
                'datos' => [
                    'nombre' => 'Etapa de prueba',
                    'orden_secuencial' => 10,
                    'activo' => true,
                ],
            ]);

        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Etapa de prueba']);
    }

    /**
     * Verificar la actualización de una etapa productiva existente.
     */
    public function test_actualizar_etapa_productiva(): void
    {
        $this->AutenticarComoAdministrador();
        $Etapa = EtapaProductiva::where('orden_secuencial', 1)->firstOrFail();

        $Respuesta = $this->putJson('/api/etapas-productivas/'.$Etapa->id, [
            'descripcion' => 'Descripción actualizada de la etapa.',
            'activo' => false,
        ]);

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'datos' => [
                    'id' => $Etapa->id,
                    'descripcion' => 'Descripción actualizada de la etapa.',
                    'activo' => false,
                ],
            ]);
    }

    /**
     * Verificar el registro exitoso de una unidad productiva dentro del área sembrada disponible.
     */
    public function test_registrar_unidad_productiva_exitosa(): void
    {
        $this->AutenticarComoAdministrador();
        $Seccion = $this->ObtenerSeccion('SEC-001');

        $Respuesta = $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $Seccion->id,
            'codigo' => 'UP-TEST-001',
            'area_hectareas' => 3,
            'fecha_siembra' => now()->toDateString(),
            'estado' => 'activa',
        ]);

        $Respuesta->assertStatus(201)
            ->assertJson([
                'exito' => true,
                'codigo' => 201,
                'datos' => [
                    'seccion_id' => $Seccion->id,
                    'codigo' => 'UP-TEST-001',
                    'area_hectareas' => 3,
                ],
            ]);

        $this->assertDatabaseHas('unidades_productivas', [
            'seccion_id' => $Seccion->id,
            'codigo' => 'UP-TEST-001',
        ]);
    }

    /**
     * Verificar que la suma de las unidades productivas no puede superar el área sembrada de la sección.
     */
    public function test_registrar_unidad_productiva_excede_area_sembrada(): void
    {
        $this->AutenticarComoAdministrador();
        $Seccion = $this->ObtenerSeccion('SEC-001');

        $Respuesta = $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $Seccion->id,
            'codigo' => 'UP-TEST-002',
            'area_hectareas' => 4,
            'fecha_siembra' => now()->toDateString(),
        ]);

        $Respuesta->assertStatus(422)
            ->assertJson([
                'exito' => false,
                'codigo' => 422,
            ]);
    }

    /**
     * Verificar que no se pueden registrar unidades productivas en secciones sin área sembrada.
     */
    public function test_registrar_unidad_productiva_en_seccion_sin_area_sembrada(): void
    {
        $this->AutenticarComoAdministrador();
        $Seccion = $this->ObtenerSeccion('SEC-002');

        $Respuesta = $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $Seccion->id,
            'codigo' => 'UP-TEST-003',
            'area_hectareas' => 2,
            'fecha_siembra' => now()->toDateString(),
        ]);

        $Respuesta->assertStatus(422)
            ->assertJson([
                'exito' => false,
                'codigo' => 422,
            ]);
    }

    /**
     * Verificar que el cambio de etapa cierra el registro anterior y abre uno nuevo vigente.
     */
    public function test_cambiar_etapa_cierra_registro_anterior_y_abre_uno_nuevo(): void
    {
        $this->AutenticarComoAdministrador();
        $Unidad = UnidadProductiva::where('codigo', 'UP-001')->firstOrFail();
        $EtapaDesarrollo = EtapaProductiva::where('orden_secuencial', 3)->firstOrFail();
        $EtapaFloracion = EtapaProductiva::where('orden_secuencial', 5)->firstOrFail();

        $Respuesta = $this->patchJson('/api/unidades-productivas/'.$Unidad->id.'/etapa', [
            'etapa_productiva_id' => $EtapaFloracion->id,
            'fecha_inicio' => now()->toDateString(),
            'observaciones' => 'Cambio de etapa validado por pruebas automatizadas.',
        ]);

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'codigo' => 200,
                'datos' => [
                    'id' => $Unidad->id,
                    'etapa_actual' => [
                        'etapa_productiva_id' => $EtapaFloracion->id,
                        'estado_registro' => 'vigente',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $Unidad->id,
            'etapa_productiva_id' => $EtapaDesarrollo->id,
            'estado_registro' => 'cerrado',
        ]);

        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $Unidad->id,
            'etapa_productiva_id' => $EtapaFloracion->id,
            'estado_registro' => 'vigente',
            'fecha_fin' => null,
        ]);

        $this->assertSame(3, HistorialEtapa::where('unidad_productiva_id', $Unidad->id)->count());
    }

    /**
     * Verificar que no se puede cambiar a la misma etapa vigente.
     */
    public function test_cambiar_etapa_rechaza_la_misma_etapa_vigente(): void
    {
        $this->AutenticarComoAdministrador();
        $Unidad = UnidadProductiva::where('codigo', 'UP-001')->firstOrFail();
        $EtapaVigente = EtapaProductiva::where('orden_secuencial', 3)->firstOrFail();

        $Respuesta = $this->patchJson('/api/unidades-productivas/'.$Unidad->id.'/etapa', [
            'etapa_productiva_id' => $EtapaVigente->id,
        ]);

        $Respuesta->assertStatus(422)
            ->assertJson([
                'exito' => false,
                'codigo' => 422,
            ]);
    }

    /**
     * Verificar que no se pueden asociar etapas a una unidad sin área sembrada.
     */
    public function test_cambiar_etapa_rechaza_unidad_sin_area_sembrada(): void
    {
        $this->AutenticarComoAdministrador();
        $Lote = Lote::where('codigo', 'LOT-001')->firstOrFail();

        $SeccionSinSiembra = Seccion::create([
            'lote_id' => $Lote->id,
            'codigo' => 'SEC-TEST-SIN-SIEMBRA',
            'nombre' => 'Sección sin siembra',
            'area_total_hectareas' => 5,
            'estado_utilizacion' => 'disponible',
            'fecha_registro' => now(),
        ]);

        DistribucionArea::create([
            'seccion_id' => $SeccionSinSiembra->id,
            'area_sin_preparar' => 0,
            'area_preparada' => 0,
            'area_sembrada' => 0,
            'area_disponible' => 5,
        ]);

        $UnidadSinSiembra = UnidadProductiva::create([
            'seccion_id' => $SeccionSinSiembra->id,
            'codigo' => 'UP-TEST-SIN-SIEMBRA',
            'area_hectareas' => 2,
            'fecha_siembra' => now()->toDateString(),
            'estado' => 'activa',
        ]);

        $Etapa = EtapaProductiva::where('orden_secuencial', 2)->firstOrFail();

        $Respuesta = $this->patchJson('/api/unidades-productivas/'.$UnidadSinSiembra->id.'/etapa', [
            'etapa_productiva_id' => $Etapa->id,
        ]);

        $Respuesta->assertStatus(422)
            ->assertJson([
                'exito' => false,
                'codigo' => 422,
            ]);
    }

    /**
     * Verificar la consulta de la etapa actual de una unidad productiva.
     */
    public function test_consultar_etapa_actual(): void
    {
        $this->AutenticarComoAdministrador();
        $Unidad = UnidadProductiva::where('codigo', 'UP-001')->firstOrFail();
        $EtapaDesarrollo = EtapaProductiva::where('orden_secuencial', 3)->firstOrFail();

        $Respuesta = $this->getJson('/api/unidades-productivas/'.$Unidad->id.'/etapa-actual');

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'datos' => [
                    'unidad_productiva_id' => $Unidad->id,
                    'etapa_actual' => [
                        'etapa_productiva_id' => $EtapaDesarrollo->id,
                        'estado_registro' => 'vigente',
                    ],
                ],
            ]);
    }

    /**
     * Verificar la consulta del historial de etapas de una unidad productiva.
     */
    public function test_consultar_historial_de_etapas(): void
    {
        $this->AutenticarComoAdministrador();
        $Unidad = UnidadProductiva::where('codigo', 'UP-001')->firstOrFail();

        $Respuesta = $this->getJson('/api/unidades-productivas/'.$Unidad->id.'/historial');

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'datos' => [
                    'unidad_productiva_id' => $Unidad->id,
                    'cantidad_registros' => 2,
                ],
            ])
            ->assertJsonCount(2, 'datos.historial');
    }

    /**
     * Verificar la consulta de secciones asociadas a una etapa productiva.
     */
    public function test_listar_secciones_por_etapa(): void
    {
        $this->AutenticarComoAdministrador();
        $EtapaDesarrollo = EtapaProductiva::where('orden_secuencial', 3)->firstOrFail();

        $Respuesta = $this->getJson('/api/etapas-productivas/'.$EtapaDesarrollo->id.'/secciones');

        $Respuesta->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'datos' => [
                    'etapa' => [
                        'id' => $EtapaDesarrollo->id,
                    ],
                    'cantidad_secciones' => 1,
                ],
            ])
            ->assertJsonPath('datos.secciones.0.codigo', 'SEC-001');
    }

    /**
     * Verificar que las rutas de escritura requieren autenticación (401).
     */
    public function test_escritura_requiere_autenticacion(): void
    {
        $Respuesta = $this->postJson('/api/etapas-productivas', [
            'nombre' => 'Etapa sin autenticación',
        ]);

        $Respuesta->assertStatus(401)
            ->assertJson([
                'exito' => false,
                'codigo' => 401,
            ]);
    }

    /**
     * Verificar que el rol consultor no puede ejecutar operaciones de escritura (403).
     */
    public function test_consultor_no_puede_escribir(): void
    {
        $UsuarioConsultor = User::where('email', 'consultor@pina.local')->firstOrFail();
        Sanctum::actingAs($UsuarioConsultor);

        $Respuesta = $this->postJson('/api/etapas-productivas', [
            'nombre' => 'Etapa creada por consultor',
        ]);

        $Respuesta->assertStatus(403)
            ->assertJson([
                'exito' => false,
                'codigo' => 403,
            ]);
    }

    /**
     * Verificar que el rol consultor sí puede consultar el catálogo de etapas.
     */
    public function test_consultor_puede_consultar_etapas(): void
    {
        $UsuarioConsultor = User::where('email', 'consultor@pina.local')->firstOrFail();
        Sanctum::actingAs($UsuarioConsultor);

        $Respuesta = $this->getJson('/api/etapas-productivas');

        $Respuesta->assertStatus(200)
            ->assertJson(['exito' => true, 'codigo' => 200]);
    }
}
