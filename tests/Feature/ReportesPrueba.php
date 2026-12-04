<?php

namespace Tests\Feature;

use App\Models\DistribucionArea;
use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportesPrueba extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Autenticar un usuario según su rol para las pruebas de reportes.
     */
    private function AutenticarPorRol(string $CorreoUsuario): User
    {
        $Usuario = User::where('email', $CorreoUsuario)->firstOrFail();
        Sanctum::actingAs($Usuario);

        return $Usuario;
    }

    /**
     * Verificar que las rutas de reportes requieren autenticación (401).
     */
    public function test_reportes_requieren_autenticacion(): void
    {
        $this->getJson('/api/reportes/totales')
            ->assertStatus(401)
            ->assertJsonPath('exito', false)
            ->assertJsonPath('codigo', 401);

        $this->getJson('/api/fincas/1/resumen')
            ->assertStatus(401)
            ->assertJsonPath('exito', false)
            ->assertJsonPath('codigo', 401);
    }

    /**
     * Verificar que el rol consultor puede acceder a todos los reportes de solo lectura.
     */
    public function test_consultor_puede_consultar_todos_los_reportes(): void
    {
        $this->AutenticarPorRol('consultor@pina.local');
        $FincaDemo = Finca::where('codigo', 'FIN-001')->firstOrFail();

        $this->getJson("/api/fincas/{$FincaDemo->id}/resumen")->assertStatus(200);
        $this->getJson('/api/reportes/areas-por-finca')->assertStatus(200);
        $this->getJson('/api/reportes/areas-por-lote')->assertStatus(200);
        $this->getJson('/api/reportes/areas-por-seccion')->assertStatus(200);
        $this->getJson('/api/reportes/totales')->assertStatus(200);
        $this->getJson('/api/reportes/produccion-por-etapa')->assertStatus(200);
    }

    /**
     * Verificar que el resumen productivo de una finca calcula correctamente estructura, áreas y etapas.
     */
    public function test_resumen_de_finca_calcula_estructura_areas_y_etapas(): void
    {
        $this->AutenticarPorRol('admin@pina.local');
        $FincaDemo = Finca::where('codigo', 'FIN-001')->firstOrFail();

        $Respuesta = $this->getJson("/api/fincas/{$FincaDemo->id}/resumen");

        $Respuesta->assertStatus(200)
            ->assertJsonPath('exito', true)
            ->assertJsonPath('datos.finca.codigo', 'FIN-001')
            ->assertJsonPath('datos.finca.area_total_hectareas', 150)
            ->assertJsonPath('datos.estructura.cantidad_lotes', 2)
            ->assertJsonPath('datos.estructura.cantidad_secciones', 2)
            ->assertJsonPath('datos.estructura.cantidad_unidades_productivas', 1)
            ->assertJsonPath('datos.estructura.area_ocupada_lotes', 100)
            ->assertJsonPath('datos.estructura.area_libre_finca', 50)
            ->assertJsonPath('datos.estructura.area_asignada_secciones', 45)
            ->assertJsonPath('datos.distribucion_areas.area_sin_preparar', 7)
            ->assertJsonPath('datos.distribucion_areas.area_preparada', 13)
            ->assertJsonPath('datos.distribucion_areas.area_sembrada', 18)
            ->assertJsonPath('datos.distribucion_areas.area_disponible', 7)
            ->assertJsonPath('datos.distribucion_areas.area_clasificada_total', 45)
            ->assertJsonPath('datos.distribucion_areas.porcentaje_siembra', 12)
            ->assertJsonCount(1, 'datos.produccion_por_etapa')
            ->assertJsonPath('datos.produccion_por_etapa.0.nombre', 'Desarrollo vegetativo')
            ->assertJsonPath('datos.produccion_por_etapa.0.cantidad_secciones', 1)
            ->assertJsonPath('datos.produccion_por_etapa.0.area_sembrada_hectareas', 15);
    }

    /**
     * Verificar que el resumen de una finca inexistente o eliminada devuelve 404.
     */
    public function test_resumen_de_finca_inexistente_o_eliminada_retorna_404(): void
    {
        $this->AutenticarPorRol('admin@pina.local');

        $this->getJson('/api/fincas/99999/resumen')
            ->assertStatus(404)
            ->assertJsonPath('exito', false);

        $FincaDemo = Finca::where('codigo', 'FIN-001')->firstOrFail();
        $FincaDemo->delete();

        $this->getJson("/api/fincas/{$FincaDemo->id}/resumen")
            ->assertStatus(404)
            ->assertJsonPath('exito', false);
    }

    /**
     * Verificar el consolidado de áreas por finca y exclusión de fincas eliminadas lógicamente.
     */
    public function test_reporte_areas_por_finca_consolida_y_excluye_eliminadas(): void
    {
        $this->AutenticarPorRol('admin@pina.local');

        $FincaEliminada = Finca::create([
            'codigo' => 'FIN-DEL',
            'nombre' => 'Finca Eliminada',
            'ubicacion' => 'Guápiles',
            'area_total_hectareas' => 80.00,
            'estado' => 'activa',
            'fecha_registro' => now(),
        ]);
        $FincaEliminada->delete();

        $Respuesta = $this->getJson('/api/reportes/areas-por-finca');

        $Respuesta->assertStatus(200)
            ->assertJsonPath('datos.cantidad_fincas', 1)
            ->assertJsonPath('datos.fincas.0.codigo', 'FIN-001')
            ->assertJsonPath('datos.fincas.0.area_sin_preparar', 7)
            ->assertJsonPath('datos.fincas.0.area_preparada', 13)
            ->assertJsonPath('datos.fincas.0.area_sembrada', 18)
            ->assertJsonPath('datos.fincas.0.area_disponible', 7)
            ->assertJsonPath('datos.fincas.0.area_clasificada_total', 45);
    }

    /**
     * Verificar el reporte de distribución de áreas por lote y filtro por finca.
     */
    public function test_reporte_areas_por_lote_calcula_distribucion_y_filtra(): void
    {
        $this->AutenticarPorRol('operador@pina.local');
        $FincaDemo = Finca::where('codigo', 'FIN-001')->firstOrFail();

        $Respuesta = $this->getJson("/api/reportes/areas-por-lote?finca_id={$FincaDemo->id}");

        $Respuesta->assertStatus(200)
            ->assertJsonPath('datos.cantidad_lotes', 2)
            ->assertJsonPath('datos.lotes.0.codigo', 'LOT-001')
            ->assertJsonPath('datos.lotes.0.area_asignada_secciones', 45)
            ->assertJsonPath('datos.lotes.0.area_libre_lote', 15)
            ->assertJsonPath('datos.lotes.0.area_sembrada', 18)
            ->assertJsonPath('datos.lotes.1.codigo', 'LOT-002')
            ->assertJsonPath('datos.lotes.1.area_clasificada_total', 0);
    }

    /**
     * Verificar el reporte de áreas por sección con filtros de condición y lote.
     */
    public function test_reporte_areas_por_seccion_soporta_filtros(): void
    {
        $this->AutenticarPorRol('consultor@pina.local');

        $RespuestaTodas = $this->getJson('/api/reportes/areas-por-seccion');
        $RespuestaTodas->assertStatus(200)
            ->assertJsonPath('datos.cantidad_secciones', 2);

        $RespuestaEnProduccion = $this->getJson('/api/reportes/areas-por-seccion?condicion=en_produccion');
        $RespuestaEnProduccion->assertStatus(200)
            ->assertJsonPath('datos.cantidad_secciones', 1)
            ->assertJsonPath('datos.secciones.0.codigo', 'SEC-001')
            ->assertJsonPath('datos.secciones.0.area_sembrada', 18)
            ->assertJsonPath('datos.secciones.0.area_unidades_productivas', 15);
    }

    /**
     * Verificar el reporte de totales globales sin duplicación de superficies.
     */
    public function test_reporte_totales_generales_consolida_sin_duplicar(): void
    {
        $this->AutenticarPorRol('admin@pina.local');

        $Respuesta = $this->getJson('/api/reportes/totales');

        $Respuesta->assertStatus(200)
            ->assertJsonPath('datos.cantidad_fincas', 1)
            ->assertJsonPath('datos.cantidad_lotes', 2)
            ->assertJsonPath('datos.cantidad_secciones', 2)
            ->assertJsonPath('datos.cantidad_unidades_productivas', 1)
            ->assertJsonPath('datos.area_total_fincas_hectareas', 150)
            ->assertJsonPath('datos.area_total_lotes_hectareas', 100)
            ->assertJsonPath('datos.area_total_secciones_hectareas', 45)
            ->assertJsonPath('datos.area_sin_preparar_hectareas', 7)
            ->assertJsonPath('datos.area_preparada_hectareas', 13)
            ->assertJsonPath('datos.area_sembrada_hectareas', 18)
            ->assertJsonPath('datos.area_disponible_hectareas', 7)
            ->assertJsonPath('datos.area_clasificada_total_hectareas', 45)
            ->assertJsonPath('datos.area_unidades_productivas_hectareas', 15);
    }

    /**
     * Verificar el reporte de producción por etapa: cuenta secciones únicas y área sembrada vigente.
     */
    public function test_reporte_produccion_por_etapa_cuenta_secciones_y_area_sembrada_vigente(): void
    {
        $this->AutenticarPorRol('admin@pina.local');

        // Agregar una segunda unidad productiva en la misma sección SEC-001 en la misma etapa vigente
        $SeccionUno = Seccion::where('codigo', 'SEC-001')->firstOrFail();
        $EtapaDesarrollo = EtapaProductiva::where('nombre', 'Desarrollo vegetativo')->firstOrFail();

        $SegundaUnidad = UnidadProductiva::create([
            'seccion_id' => $SeccionUno->id,
            'codigo' => 'UP-002',
            'area_hectareas' => 3.00,
            'fecha_siembra' => now()->subMonths(2)->toDateString(),
            'estado' => 'activa',
        ]);

        HistorialEtapa::create([
            'unidad_productiva_id' => $SegundaUnidad->id,
            'etapa_productiva_id' => $EtapaDesarrollo->id,
            'fecha_inicio' => now()->subMonths(1)->toDateString(),
            'fecha_fin' => null,
            'observaciones' => 'Segunda unidad en desarrollo vegetativo.',
            'estado_registro' => 'vigente',
        ]);

        // Crear una sección sin área sembrada para confirmar que no aparece en producción
        $LoteDos = Lote::where('codigo', 'LOT-002')->firstOrFail();
        $SeccionSinSiembra = Seccion::create([
            'lote_id' => $LoteDos->id,
            'codigo' => 'SEC-VACIA',
            'nombre' => 'Sección sin siembra',
            'area_total_hectareas' => 10.00,
            'estado_utilizacion' => 'disponible',
            'fecha_registro' => now(),
        ]);

        DistribucionArea::create([
            'seccion_id' => $SeccionSinSiembra->id,
            'area_sin_preparar' => 0.00,
            'area_preparada' => 0.00,
            'area_sembrada' => 0.00,
            'area_disponible' => 10.00,
        ]);

        $Respuesta = $this->getJson('/api/reportes/produccion-por-etapa?solo_con_produccion=1');

        $Respuesta->assertStatus(200)
            ->assertJsonCount(1, 'datos.etapas')
            ->assertJsonPath('datos.etapas.0.nombre', 'Desarrollo vegetativo')
            ->assertJsonPath('datos.etapas.0.cantidad_secciones', 1)
            ->assertJsonPath('datos.etapas.0.cantidad_unidades_productivas', 2)
            ->assertJsonPath('datos.etapas.0.area_sembrada_hectareas', 18)
            ->assertJsonPath('datos.totales.total_secciones_en_produccion', 1)
            ->assertJsonPath('datos.totales.total_unidades_productivas', 2)
            ->assertJsonPath('datos.totales.total_area_sembrada_hectareas', 18);
    }
}
