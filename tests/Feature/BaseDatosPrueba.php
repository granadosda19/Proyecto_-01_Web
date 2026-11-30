<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaseDatosPrueba extends TestCase
{
    use RefreshDatabase;

    /**
     * Verificar que los seeders cargan correctamente los roles y usuarios de prueba.
     */
    public function test_seeders_cargan_roles_y_usuarios_correctamente(): void
    {
        $this->seed();

        $this->assertDatabaseHas('roles', ['nombre' => 'admin']);
        $this->assertDatabaseHas('roles', ['nombre' => 'operador']);
        $this->assertDatabaseHas('roles', ['nombre' => 'consultor']);

        $this->assertDatabaseHas('users', ['email' => 'admin@pina.local']);
        $this->assertDatabaseHas('users', ['email' => 'operador@pina.local']);
        $this->assertDatabaseHas('users', ['email' => 'consultor@pina.local']);
    }

    /**
     * Verificar que el catálogo de 9 etapas productivas obligatorias está completo.
     */
    public function test_catalogo_de_etapas_productivas_contiene_nueve_etapas(): void
    {
        $this->seed();

        $this->assertCount(9, EtapaProductiva::all());
        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Preparación del terreno']);
        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Siembra']);
        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Cosecha']);
    }

    /**
     * Verificar relaciones y soft deletes en Finca, Lote y Sección.
     */
    public function test_relaciones_y_eliminacion_logica_de_finca_lote_y_seccion(): void
    {
        $this->seed();

        $Finca = Finca::where('codigo', 'FIN-001')->first();
        $this->assertNotNull($Finca);
        $this->assertGreaterThan(0, $Finca->Lotes()->count());

        $Lote = $Finca->Lotes()->first();
        $this->assertNotNull($Lote);
        $this->assertGreaterThan(0, $Lote->Secciones()->count());

        $Seccion = $Lote->Secciones()->first();
        $this->assertNotNull($Seccion);
        $this->assertNotNull($Seccion->DistribucionArea);

        // Prueba de SoftDeletes
        $Finca->delete();
        $this->assertSoftDeleted('fincas', ['id' => $Finca->id]);
        $this->assertDatabaseHas('fincas', ['id' => $Finca->id]);
    }
}
