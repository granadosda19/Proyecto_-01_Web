<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistribucionArea extends Model
{
    use HasFactory;

    protected $table = 'distribucion_areas';

    protected $fillable = [
        'seccion_id',
        'area_sin_preparar',
        'area_preparada',
        'area_sembrada',
        'area_disponible',
    ];

    protected function casts(): array
    {
        return [
            'area_sin_preparar' => 'decimal:2',
            'area_preparada' => 'decimal:2',
            'area_sembrada' => 'decimal:2',
            'area_disponible' => 'decimal:2',
        ];
    }

    /**
     * Sección a la que pertenece esta distribución.
     */
    public function Seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }

    /**
     * Calcular la sumatoria de las áreas distribuidas.
     */
    public function CalcularSumaAreas(): float
    {
        return (float) $this->area_sin_preparar +
               (float) $this->area_preparada +
               (float) $this->area_sembrada +
               (float) $this->area_disponible;
    }
}
