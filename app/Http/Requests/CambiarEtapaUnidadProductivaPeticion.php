<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CambiarEtapaUnidadProductivaPeticion extends FormRequest
{
    /**
     * Determinar si el usuario está autorizado para realizar esta solicitud.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para cambiar la etapa de una unidad productiva.
     */
    public function rules(): array
    {
        return [
            'etapa_productiva_id' => ['required', 'integer', 'exists:etapas_productivas,id'],
            'fecha_inicio' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string'],
        ];
    }

    /**
     * Mensajes de validación en español.
     */
    public function messages(): array
    {
        return [
            'etapa_productiva_id.required' => 'La etapa productiva es obligatoria.',
            'etapa_productiva_id.integer' => 'La etapa productiva debe ser un identificador válido.',
            'etapa_productiva_id.exists' => 'La etapa productiva indicada no existe.',
            'fecha_inicio.date' => 'La fecha de inicio debe ser una fecha válida.',
            'observaciones.string' => 'Las observaciones deben ser texto.',
        ];
    }
}
