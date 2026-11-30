<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEtapa extends Model
{
    use HasFactory;

    protected $table = 'historial_etapas';

    protected $fillable = [
        'unidad_productiva_id',
        'etapa_productiva_id',
        'fecha_inicio',
        'fecha_fin',
        'observaciones',
        'estado_registro',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /**
     * Unidad productiva asociada.
     */
    public function UnidadProductiva(): BelongsTo
    {
        return $this->belongsTo(UnidadProductiva::class, 'unidad_productiva_id');
    }

    /**
     * Etapa productiva asignada.
     */
    public function EtapaProductiva(): BelongsTo
    {
        return $this->belongsTo(EtapaProductiva::class, 'etapa_productiva_id');
    }
}
