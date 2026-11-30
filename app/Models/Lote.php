<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lote extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lotes';

    protected $fillable = [
        'finca_id',
        'codigo',
        'nombre',
        'area_total_hectareas',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'area_total_hectareas' => 'decimal:2',
        ];
    }

    /**
     * Finca a la que pertenece el lote.
     */
    public function Finca(): BelongsTo
    {
        return $this->belongsTo(Finca::class, 'finca_id');
    }

    /**
     * Secciones que pertenecen a este lote.
     */
    public function Secciones(): HasMany
    {
        return $this->hasMany(Seccion::class, 'lote_id');
    }

    /**
     * Calcular suma de áreas de las secciones pertenecientes a este lote.
     */
    public function CalcularAreaOcupadaSecciones(): float
    {
        return (float) $this->Secciones()->sum('area_total_hectareas');
    }

    /**
     * Calcular área libre que aún no ha sido asignada a secciones.
     */
    public function CalcularAreaDisponible(): float
    {
        $AreaOcupada = $this->CalcularAreaOcupadaSecciones();
        $AreaTotal = (float) $this->area_total_hectareas;
        return max(0, $AreaTotal - $AreaOcupada);
    }
}
