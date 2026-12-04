<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlujoCompletoPrueba extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Ejecutar el flujo completo de punta a punta:
     * Ingreso -> Finca -> Lote -> Sección -> Distribución de áreas -> Unidades productivas
     * -> Cambio de etapas con historial -> Reportes consolidados -> Eliminación lógica -> Salida.
     */
    public function test_flujo_completo_de_punta_a_punta(): void
    {
        // 1. Iniciar sesión como administrador
        $RespuestaIngreso = $this->postJson('/api/autenticacion/ingresar', [
            'email' => 'admin@pina.local',
            'password' => 'admin123',
        ]);

        $RespuestaIngreso->assertStatus(200)
            ->assertJsonPath('exito', true)
            ->assertJsonStructure(['datos' => ['token', 'tipo_token', 'usuario']]);

        $TokenAdmin = $RespuestaIngreso->json('datos.token');
        $CabecerasAuth = ['Authorization' => 'Bearer '.$TokenAdmin];

        // 2. Registrar una nueva finca
        $RespuestaFinca = $this->withHeaders($CabecerasAuth)->postJson('/api/fincas', [
            'codigo' => 'FIN-E2E',
            'nombre' => 'Finca Valle Dorado E2E',
            'ubicacion' => 'Aguas Zarcas, San Carlos',
            'area_total_hectareas' => 120.00,
            'estado' => 'activa',
        ]);

        $RespuestaFinca->assertStatus(201)
            ->assertJsonPath('datos.codigo', 'FIN-E2E');
        $IdFinca = $RespuestaFinca->json('datos.id');

        // 3. Registrar un lote dentro de la finca
        $RespuestaLote = $this->withHeaders($CabecerasAuth)->postJson("/api/fincas/{$IdFinca}/lotes", [
            'codigo' => 'LOT-E2E-1',
            'nombre' => 'Lote Este E2E',
            'area_total_hectareas' => 50.00,
            'estado' => 'activo',
        ]);

        $RespuestaLote->assertStatus(201)
            ->assertJsonPath('datos.codigo', 'LOT-E2E-1');
        $IdLote = $RespuestaLote->json('datos.id');

        // 4. Registrar una sección dentro del lote
        $RespuestaSeccion = $this->withHeaders($CabecerasAuth)->postJson('/api/secciones', [
            'lote_id' => $IdLote,
            'codigo' => 'SEC-E2E-1',
            'nombre' => 'Sección Experimental MD2',
            'area_total_hectareas' => 30.00,
            'estado_utilizacion' => 'disponible',
        ]);

        $RespuestaSeccion->assertStatus(201)
            ->assertJsonPath('datos.codigo', 'SEC-E2E-1');
        $IdSeccion = $RespuestaSeccion->json('datos.id');

        // 5. Verificar regla de negocio: no se puede crear unidad productiva sin área sembrada
        $EtapaSiembra = EtapaProductiva::where('nombre', 'Siembra')->firstOrFail();
        $EtapaDesarrollo = EtapaProductiva::where('nombre', 'Desarrollo vegetativo')->firstOrFail();
        $EtapaInduccion = EtapaProductiva::where('nombre', 'Inducción floral')->firstOrFail();

        $this->withHeaders($CabecerasAuth)->postJson('/api/unidades-productivas', [
            'seccion_id' => $IdSeccion,
            'codigo' => 'UP-E2E-FALLA',
            'area_hectareas' => 5.00,
            'fecha_siembra' => '2026-08-01',
            'etapa_productiva_id' => $EtapaSiembra->id,
        ])->assertStatus(422);

        // 6. Verificar regla de negocio: la suma de áreas clasificadas no puede superar el total de la sección
        $this->withHeaders($CabecerasAuth)->patchJson("/api/secciones/{$IdSeccion}/areas", [
            'area_sin_preparar' => 10.00,
            'area_preparada' => 10.00,
            'area_sembrada' => 10.00,
            'area_disponible' => 5.00,
        ])->assertStatus(422);

        // 7. Actualizar distribución válida de áreas de la sección (3 + 5 + 20 + 2 = 30 ha)
        $this->withHeaders($CabecerasAuth)->patchJson("/api/secciones/{$IdSeccion}/areas", [
            'area_sin_preparar' => 3.00,
            'area_preparada' => 5.00,
            'area_sembrada' => 20.00,
            'area_disponible' => 2.00,
        ])->assertStatus(200)
            ->assertJsonPath('datos.area_sembrada', 20)
            ->assertJsonPath('datos.suma_clasificada', 30);

        // 8. Registrar dos unidades productivas con fechas de siembra distintas (12 ha + 8 ha = 20 ha)
        $RespuestaUnidadUno = $this->withHeaders($CabecerasAuth)->postJson('/api/unidades-productivas', [
            'seccion_id' => $IdSeccion,
            'codigo' => 'UP-E2E-01',
            'area_hectareas' => 12.00,
            'fecha_siembra' => '2026-08-01',
        ]);

        $RespuestaUnidadUno->assertStatus(201);
        $IdUnidadUno = $RespuestaUnidadUno->json('datos.id');

        $RespuestaUnidadDos = $this->withHeaders($CabecerasAuth)->postJson('/api/unidades-productivas', [
            'seccion_id' => $IdSeccion,
            'codigo' => 'UP-E2E-02',
            'area_hectareas' => 8.00,
            'fecha_siembra' => '2026-09-01',
        ]);

        $RespuestaUnidadDos->assertStatus(201);
        $IdUnidadDos = $RespuestaUnidadDos->json('datos.id');

        // 9. Asignar etapas iniciales y avanzar la primera unidad productiva validando cierre de historial
        $this->withHeaders($CabecerasAuth)->patchJson("/api/unidades-productivas/{$IdUnidadUno}/etapa", [
            'etapa_productiva_id' => $EtapaSiembra->id,
            'fecha_inicio' => '2026-08-01',
            'observaciones' => 'Primera siembra de bloque MD2.',
        ])->assertStatus(200);

        $this->withHeaders($CabecerasAuth)->patchJson("/api/unidades-productivas/{$IdUnidadDos}/etapa", [
            'etapa_productiva_id' => $EtapaSiembra->id,
            'fecha_inicio' => '2026-09-01',
            'observaciones' => 'Segunda siembra escalonada.',
        ])->assertStatus(200);

        $this->withHeaders($CabecerasAuth)->patchJson("/api/unidades-productivas/{$IdUnidadUno}/etapa", [
            'etapa_productiva_id' => $EtapaDesarrollo->id,
            'fecha_inicio' => '2026-09-15',
            'observaciones' => 'Transición a desarrollo vegetativo.',
        ])->assertStatus(200);

        $this->withHeaders($CabecerasAuth)->patchJson("/api/unidades-productivas/{$IdUnidadUno}/etapa", [
            'etapa_productiva_id' => $EtapaInduccion->id,
            'fecha_inicio' => '2026-11-10',
            'observaciones' => 'Aplicación de inducción floral.',
        ])->assertStatus(200);

        $this->withHeaders($CabecerasAuth)->getJson("/api/unidades-productivas/{$IdUnidadUno}/etapa-actual")
            ->assertStatus(200)
            ->assertJsonPath('datos.etapa_actual.etapa_productiva.nombre', 'Inducción floral')
            ->assertJsonPath('datos.etapa_actual.estado_registro', 'vigente');

        $this->withHeaders($CabecerasAuth)->getJson("/api/unidades-productivas/{$IdUnidadUno}/historial")
            ->assertStatus(200)
            ->assertJsonPath('datos.cantidad_registros', 3)
            ->assertJsonPath('datos.historial.0.estado_registro', 'cerrado')
            ->assertJsonPath('datos.historial.1.estado_registro', 'cerrado')
            ->assertJsonPath('datos.historial.2.estado_registro', 'vigente');

        // 10. Consultar resumen productivo de la nueva finca y reportes filtrados por finca
        $this->withHeaders($CabecerasAuth)->getJson("/api/fincas/{$IdFinca}/resumen")
            ->assertStatus(200)
            ->assertJsonPath('datos.estructura.cantidad_lotes', 1)
            ->assertJsonPath('datos.estructura.cantidad_secciones', 1)
            ->assertJsonPath('datos.estructura.cantidad_unidades_productivas', 2)
            ->assertJsonPath('datos.distribucion_areas.area_sin_preparar', 3)
            ->assertJsonPath('datos.distribucion_areas.area_preparada', 5)
            ->assertJsonPath('datos.distribucion_areas.area_sembrada', 20)
            ->assertJsonPath('datos.distribucion_areas.area_disponible', 2)
            ->assertJsonCount(2, 'datos.produccion_por_etapa');

        $this->withHeaders($CabecerasAuth)->getJson("/api/reportes/totales?finca_id={$IdFinca}")
            ->assertStatus(200)
            ->assertJsonPath('datos.area_sin_preparar_hectareas', 3)
            ->assertJsonPath('datos.area_preparada_hectareas', 5)
            ->assertJsonPath('datos.area_sembrada_hectareas', 20)
            ->assertJsonPath('datos.area_disponible_hectareas', 2)
            ->assertJsonPath('datos.area_unidades_productivas_hectareas', 20);

        $this->withHeaders($CabecerasAuth)->getJson("/api/reportes/produccion-por-etapa?finca_id={$IdFinca}&solo_con_produccion=1")
            ->assertStatus(200)
            ->assertJsonCount(2, 'datos.etapas')
            ->assertJsonPath('datos.totales.total_secciones_en_produccion', 1)
            ->assertJsonPath('datos.totales.total_unidades_productivas', 2)
            ->assertJsonPath('datos.totales.total_area_sembrada_hectareas', 20);

        // 11. Eliminar lógicamente la finca y confirmar que ya no aparece en el reporte de fincas
        $this->withHeaders($CabecerasAuth)->deleteJson("/api/fincas/{$IdFinca}")
            ->assertStatus(200);

        $this->withHeaders($CabecerasAuth)->getJson("/api/fincas/{$IdFinca}/resumen")
            ->assertStatus(404);

        // 12. Cerrar sesión
        $this->withHeaders($CabecerasAuth)->postJson('/api/autenticacion/salir')
            ->assertStatus(200)
            ->assertJsonPath('exito', true);
    }
}
