<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->ConfigurarLimitadoresDeTasa();
        $this->ConfigurarPuertasDeAutorizacion();
    }

    /**
     * Configurar limitadores de tasa (Rate Limiting) para rutas de la API.
     */
    protected function ConfigurarLimitadoresDeTasa(): void
    {
        // Limitador general para la API: 60 peticiones por minuto por usuario o IP
        RateLimiter::for('api', function (Request $Peticion) {
            $Identificador = $Peticion->user()?->id ?: $Peticion->ip();

            return Limit::perMinute(60)->by($Identificador);
        });

        // Limitador estricto para intento de inicio de sesión: 5 peticiones por minuto por IP/email
        RateLimiter::for('ingreso', function (Request $Peticion) {
            $ClaveLimite = (string) $Peticion->input('email', '').'|'.$Peticion->ip();

            return Limit::perMinute(5)->by($ClaveLimite);
        });
    }

    /**
     * Configurar Gates para autorización granular por roles.
     */
    protected function ConfigurarPuertasDeAutorizacion(): void
    {
        Gate::define('administrar-todo', function (User $Usuario) {
            return $Usuario->TieneRol('admin') || $Usuario->TieneRol('administrador');
        });

        Gate::define('modificar-datos', function (User $Usuario) {
            return $Usuario->TieneAlgunRol(['admin', 'administrador', 'operador']);
        });

        Gate::define('eliminar-recursos', function (User $Usuario) {
            return $Usuario->TieneRol('admin') || $Usuario->TieneRol('administrador');
        });

        Gate::define('consultar-datos', function (User $Usuario) {
            return $Usuario->TieneAlgunRol(['admin', 'administrador', 'operador', 'consultor']);
        });
    }
}
