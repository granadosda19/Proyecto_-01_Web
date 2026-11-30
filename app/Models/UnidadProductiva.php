<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UnidadProductiva extends Model
{
    use HasFactory;

    protected $table = 'unidades_productivas';

    protected $fillable = [
        'seccion_id',
        'codigo',
        'area_hectareas',
        'fecha_siembra',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'area_hectareas' => 'decimal:2',
            'fecha_siembra' => 'date',
        ];
    }

    /**
     * Sección a la que pertenece esta unidad productiva.
     */
    public function Seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }

    /**
     * Historial completo de etapas por las que ha pasado.
     */
    public function HistorialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class, 'unidad_productiva_id');
    }

    /**
     * Etapa activa o vigente actualmente (sin fecha_fin).
     */
    public function EtapaActual(): HasOne
    {
        return $this->hasOne(HistorialEtapa::class, 'unidad_productiva_id')
            ->whereNull('fecha_fin')
            ->where('estado_registro', 'vigente')
            ->latestOfMany('fecha_inicio');
    }
}
