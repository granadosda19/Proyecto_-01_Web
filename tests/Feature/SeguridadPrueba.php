<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguridadPrueba extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Cargar roles y usuarios de prueba mediante seeders
        $this->seed();
    }

    /**
     * Verificar que el ingreso exitoso genera un token de Sanctum y retorna los datos del usuario.
     */
    public function test_ingreso_exitoso_genera_token_y_retorna_datos_de_usuario(): void
    {
        $DatosIngreso = [
            'email' => 'admin@pina.local',
            'password' => 'admin123',
        ];

        $Respuesta = $this->postJson('/api/autenticacion/ingresar', $DatosIngreso);

        $Respuesta->assertStatus(200)
            ->assertJsonStructure([
                'exito',
                'mensaje',
                'datos' => [
                    'token',
                    'tipo_token',
                    'usuario' => [
                        'id',
                        'nombre',
                        'email',
                        'rol',
                    ],
                ],
                'codigo',
            ])
            ->assertJson([
                'exito' => true,
                'codigo' => 200,
                'datos' => [
                    'tipo_token' => 'Bearer',
                    'usuario' => [
                        'email' => 'admin@pina.local',
                        'rol' => 'admin',
                    ],
                ],
            ]);
    }

    /**
     * Verificar que el ingreso con credenciales incorrectas retorna 401 Unauthorized.
     */
    public function test_ingreso_falla_con_credenciales_incorrectas(): void
    {
        $DatosIngreso = [
            'email' => 'admin@pina.local',
            'password' => 'clave_totalmente_erronea',
        ];

        $Respuesta = $this->postJson('/api/autenticacion/ingresar', $DatosIngreso);

        $Respuesta->assertStatus(401)
            ->assertJson([
                'exito' => false,
                'codigo' => 401,
            ]);
    }

    /**
     * Verificar que datos incompletos en el ingreso retornan 422 de validación.
     */
    public function test_ingreso_falla_con_datos_incompletos_validacion(): void
    {
        $DatosIngreso = [
            'email' => 'correo-invalido',
            // password ausente
        ];

        $Respuesta = $this->postJson('/api/autenticacion/ingresar', $DatosIngreso);

        $Respuesta->assertStatus(422)
            ->assertJsonStructure([
                'exito',
                'mensaje',
                'codigo',
                'errores' => [
                    'email',
                    'password',
                ],
            ])
            ->assertJson([
                'exito' => false,
                'codigo' => 422,
            ]);
    }

    /**
     * Verificar que el cierre de sesión revoca el token actual del usuario.
     */
    public function test_cerrar_sesion_revoca_token_actual(): void
    {
        $RespuestaIngreso = $this->postJson('/api/autenticacion/ingresar', [
            'email' => 'operador@pina.local',
            'password' => 'operador123',
        ]);

        $Token = $RespuestaIngreso->json('datos.token');

        $Cabeceras = [
            'Authorization' => 'Bearer '.$Token,
        ];

        // Cerrar sesión
        $RespuestaSalir = $this->withHeaders($Cabeceras)->postJson('/api/autenticacion/salir');

        $RespuestaSalir->assertStatus(200)
            ->assertJson([
                'exito' => true,
                'codigo' => 200,
            ]);

        // Verificar que el token fue eliminado de la base de datos
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Limpiar el estado de autenticación en memoria del contenedor de pruebas
        app('auth')->forgetGuards();

        // Verificar que el token revocado ya no puede consultar el usuario
        $RespuestaUsuario = $this->withHeaders($Cabeceras)->getJson('/api/autenticacion/usuario');
        $RespuestaUsuario->assertStatus(401);
    }

    /**
     * Verificar que solicitar una ruta protegida sin token retorna 401 Unauthorized.
     */
    public function test_peticion_sin_token_retorna_401_no_autenticado(): void
    {
        $Respuesta = $this->getJson('/api/autenticacion/usuario');

        $Respuesta->assertStatus(401)
            ->assertJson([
                'exito' => false,
                'codigo' => 401,
            ]);
    }

    /**
     * Verificar que solicitar una ruta protegida con token inválido retorna 401 Unauthorized.
     */
    public function test_peticion_con_token_invalido_retorna_401(): void
    {
        $Cabeceras = [
            'Authorization' => 'Bearer token_invalido_falso_12345',
        ];

        $Respuesta = $this->withHeaders($Cabeceras)->getJson('/api/autenticacion/usuario');

        $Respuesta->assertStatus(401)
            ->assertJson([
                'exito' => false,
                'codigo' => 401,
            ]);
    }

    /**
     * Verificar que el rol consultor no puede acceder a rutas de administración (403 Forbidden).
     */
    public function test_usuario_consultor_sin_permiso_retorna_403_prohibido(): void
    {
        $UsuarioConsultor = User::where('email', 'consultor@pina.local')->first();
        $Token = $UsuarioConsultor->createToken('token_consultor')->plainTextToken;

        $Cabeceras = [
            'Authorization' => 'Bearer '.$Token,
        ];

        // Intentar acceder a ruta restringida a administradores
        $RespuestaAdmin = $this->withHeaders($Cabeceras)->getJson('/api/seguridad/solo-administrador');

        $RespuestaAdmin->assertStatus(403)
            ->assertJson([
                'exito' => false,
                'codigo' => 403,
            ]);

        // Intentar crear recursos mediante POST con permiso.operacion
        $RespuestaCrear = $this->withHeaders($Cabeceras)->postJson('/api/seguridad/prueba-crear');

        $RespuestaCrear->assertStatus(403)
            ->assertJson([
                'exito' => false,
                'codigo' => 403,
            ]);
    }

    /**
     * Verificar que el operador puede crear recursos pero no eliminarlos (403 Forbidden al eliminar).
     */
    public function test_usuario_operador_puede_crear_pero_no_eliminar(): void
    {
        $UsuarioOperador = User::where('email', 'operador@pina.local')->first();
        $Token = $UsuarioOperador->createToken('token_operador')->plainTextToken;

        $Cabeceras = [
            'Authorization' => 'Bearer '.$Token,
        ];

        // Operador puede crear (POST)
        $RespuestaCrear = $this->withHeaders($Cabeceras)->postJson('/api/seguridad/prueba-crear');
        $RespuestaCrear->assertStatus(200);

        // Operador NO puede eliminar (DELETE)
        $RespuestaEliminar = $this->withHeaders($Cabeceras)->deleteJson('/api/seguridad/prueba-eliminar');
        $RespuestaEliminar->assertStatus(403)
            ->assertJson([
                'exito' => false,
                'codigo' => 403,
            ]);
    }

    /**
     * Verificar que el administrador tiene acceso a todas las operaciones (GET, POST, DELETE).
     */
    public function test_usuario_administrador_tiene_acceso_total(): void
    {
        $UsuarioAdmin = User::where('email', 'admin@pina.local')->first();
        $Token = $UsuarioAdmin->createToken('token_admin')->plainTextToken;

        $Cabeceras = [
            'Authorization' => 'Bearer '.$Token,
        ];

        // Acceso exclusivo de administrador
        $RespuestaSoloAdmin = $this->withHeaders($Cabeceras)->getJson('/api/seguridad/solo-administrador');
        $RespuestaSoloAdmin->assertStatus(200);

        // Crear recurso
        $RespuestaCrear = $this->withHeaders($Cabeceras)->postJson('/api/seguridad/prueba-crear');
        $RespuestaCrear->assertStatus(200);

        // Eliminar recurso
        $RespuestaEliminar = $this->withHeaders($Cabeceras)->deleteJson('/api/seguridad/prueba-eliminar');
        $RespuestaEliminar->assertStatus(200);
    }

    /**
     * Verificar que el exceso de solicitudes a la autenticación activa el límite de tasa (429 Too Many Requests).
     */
    public function test_exceso_de_solicitudes_retorna_429_limite_excedido(): void
    {
        $DatosIngreso = [
            'email' => 'fuerza_bruta@pina.local',
            'password' => 'clave_aleatoria',
        ];

        // El limitador para 'ingreso' permite 5 intentos por minuto
        for ($Intento = 1; $Intento <= 5; $Intento++) {
            $this->postJson('/api/autenticacion/ingresar', $DatosIngreso);
        }

        // El 6to intento debe ser bloqueado con HTTP 429
        $RespuestaBloqueada = $this->postJson('/api/autenticacion/ingresar', $DatosIngreso);

        $RespuestaBloqueada->assertStatus(429)
            ->assertJson([
                'exito' => false,
                'codigo' => 429,
            ]);
    }
}
