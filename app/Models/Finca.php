<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Finca extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'fincas';

    protected $fillable = [
        'codigo',
        'nombre',
        'ubicacion',
        'area_total_hectareas',
        'estado',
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
     * Lotes asociados a la finca.
     */
    public function Lotes(): HasMany
    {
        return $this->hasMany(Lote::class, 'finca_id');
    }

    /**
     * Calcular suma de áreas de los lotes pertenecientes a esta finca.
     */
    public function CalcularAreaOcupadaLotes(): float
    {
        return (float) $this->Lotes()->sum('area_total_hectareas');
    }

    /**
     * Calcular área libre que aún no ha sido asignada a lotes.
     */
    public function CalcularAreaDisponible(): float
    {
        $AreaOcupada = $this->CalcularAreaOcupadaLotes();
        $AreaTotal = (float) $this->area_total_hectareas;
        return max(0, $AreaTotal - $AreaOcupada);
    }
}
