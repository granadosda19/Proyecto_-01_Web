<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seccion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'secciones';

    protected $fillable = [
        'lote_id',
        'codigo',
        'nombre',
        'area_total_hectareas',
        'estado_utilizacion',
        'fecha_registro',
    ];

    protected function casts(): array
    {
        return [
            'area_total_hectareas' => 'decimal:2',
            'fecha_registro' => 'datetime',
        ];
    }

    /**
     * Lote al que pertenece la sección.
     */
    public function Lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }

    /**
     * Registro de desglose y distribución de áreas de la sección.
     */
    public function DistribucionArea(): HasOne
    {
        return $this->hasOne(DistribucionArea::class, 'seccion_id');
    }

    /**
     * Unidades productivas sembradas en esta sección.
     */
    public function UnidadesProductivas(): HasMany
    {
        return $this->hasMany(UnidadProductiva::class, 'seccion_id');
    }

    /**
     * Verifica si la sección tiene área sembrada efectiva.
     */
    public function TieneAreaSembrada(): bool
    {
        if (!$this->DistribucionArea) {
            return false;
        }

        return (float) $this->DistribucionArea->area_sembrada > 0;
    }

    /**
     * Calcular suma de áreas de las unidades productivas registradas en la sección.
     */
    public function CalcularAreaTotalUnidadesProductivas(): float
    {
        return (float) $this->UnidadesProductivas()->sum('area_hectareas');
    }
}
