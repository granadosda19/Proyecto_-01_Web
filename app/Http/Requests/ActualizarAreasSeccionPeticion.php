<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarAreasSeccionPeticion extends FormRequest
{
    /**
     * Determinar si el usuario está autorizado para realizar esta solicitud.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para actualizar la distribución de áreas de una sección.
     */
    public function rules(): array
    {
        return [
            'area_sin_preparar' => ['required', 'numeric', 'min:0'],
            'area_preparada' => ['required', 'numeric', 'min:0'],
            'area_sembrada' => ['required', 'numeric', 'min:0'],
            'area_disponible' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Mensajes de validación en español.
     */
    public function messages(): array
    {
        return [
            'area_sin_preparar.required' => 'El área sin preparar es obligatoria.',
            'area_sin_preparar.numeric' => 'El área sin preparar debe ser un valor numérico.',
            'area_sin_preparar.min' => 'El área sin preparar no puede ser negativa.',
            'area_preparada.required' => 'El área preparada es obligatoria.',
            'area_preparada.numeric' => 'El área preparada debe ser un valor numérico.',
            'area_preparada.min' => 'El área preparada no puede ser negativa.',
            'area_sembrada.required' => 'El área sembrada es obligatoria.',
            'area_sembrada.numeric' => 'El área sembrada debe ser un valor numérico.',
            'area_sembrada.min' => 'El área sembrada no puede ser negativa.',
            'area_disponible.required' => 'El área disponible es obligatoria.',
            'area_disponible.numeric' => 'El área disponible debe ser un valor numérico.',
            'area_disponible.min' => 'El área disponible no puede ser negativa.',
        ];
    }
}
