<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarUnidadProductivaPeticion extends FormRequest
{
    /**
     * Determinar si el usuario está autorizado para realizar esta solicitud.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para registrar una unidad productiva.
     */
    public function rules(): array
    {
        return [
            'seccion_id' => ['required', 'integer', 'exists:secciones,id'],
            'codigo' => ['required', 'string', 'max:255', 'unique:unidades_productivas,codigo'],
            'area_hectareas' => ['required', 'numeric', 'gt:0'],
            'fecha_siembra' => ['required', 'date'],
            'estado' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Mensajes de validación en español.
     */
    public function messages(): array
    {
        return [
            'seccion_id.required' => 'La sección es obligatoria.',
            'seccion_id.integer' => 'La sección debe ser un identificador válido.',
            'seccion_id.exists' => 'La sección indicada no existe.',
            'codigo.required' => 'El código de la unidad productiva es obligatorio.',
            'codigo.string' => 'El código de la unidad productiva debe ser texto.',
            'codigo.max' => 'El código de la unidad productiva no puede superar los 255 caracteres.',
            'codigo.unique' => 'Ya existe una unidad productiva con ese código.',
            'area_hectareas.required' => 'El área en hectáreas es obligatoria.',
            'area_hectareas.numeric' => 'El área en hectáreas debe ser un valor numérico.',
            'area_hectareas.gt' => 'El área en hectáreas debe ser mayor que cero.',
            'fecha_siembra.required' => 'La fecha de siembra es obligatoria.',
            'fecha_siembra.date' => 'La fecha de siembra debe ser una fecha válida.',
            'estado.string' => 'El estado debe ser texto.',
            'estado.max' => 'El estado no puede superar los 50 caracteres.',
        ];
    }
}
