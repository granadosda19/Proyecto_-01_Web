<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EtapaProductiva extends Model
{
    use HasFactory;

    protected $table = 'etapas_productivas';

    protected $fillable = [
        'nombre',
        'descripcion',
        'orden_secuencial',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'orden_secuencial' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Historiales que han utilizado esta etapa productiva.
     */
    public function HistorialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class, 'etapa_productiva_id');
    }
}
