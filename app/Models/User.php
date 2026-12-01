<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'rol_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Rol asociado al usuario.
     */
    public function Rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * Verificar si el usuario posee un rol específico.
     */
    public function TieneRol(string $NombreRol): bool
    {
        if (!$this->Rol) {
            return false;
        }

        $RolActual = $this->Rol->nombre;

        // Equivalencia entre 'admin' y 'administrador'
        if (($NombreRol === 'admin' || $NombreRol === 'administrador') &&
            ($RolActual === 'admin' || $RolActual === 'administrador')) {
            return true;
        }

        return $RolActual === $NombreRol;
    }

    /**
     * Verificar si el usuario posee alguno de los roles indicados.
     *
     * @param  array<string>  $ListaRoles
     */
    public function TieneAlgunRol(array $ListaRoles): bool
    {
        foreach ($ListaRoles as $RolABuscar) {
            if ($this->TieneRol($RolABuscar)) {
                return true;
            }
        }

        return false;
    }
}
