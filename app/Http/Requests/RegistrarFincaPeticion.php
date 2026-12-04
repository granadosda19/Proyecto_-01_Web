<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarFincaPeticion extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para registrar una finca.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ReglasValidacion = [
            'codigo' => ['required', 'string', 'max:50', 'unique:fincas,codigo'],
            'nombre' => ['required', 'string', 'max:255'],
            'ubicacion' => ['nullable', 'string', 'max:1000'],
            'area_total_hectareas' => ['required', 'numeric', 'gt:0'],
            'estado' => ['sometimes', 'string', 'in:activa,inactiva'],
            'fecha_registro' => ['sometimes', 'date'],
        ];

        return $ReglasValidacion;
    }

    /**
     * Mensajes de validación en español.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $MensajesError = [
            'codigo.required' => 'El código de la finca es obligatorio.',
            'codigo.unique' => 'Ya existe una finca registrada con ese código.',
            'codigo.max' => 'El código de la finca no debe exceder 50 caracteres.',
            'nombre.required' => 'El nombre de la finca es obligatorio.',
            'nombre.max' => 'El nombre de la finca no debe exceder 255 caracteres.',
            'area_total_hectareas.required' => 'El área total en hectáreas es obligatoria.',
            'area_total_hectareas.numeric' => 'El área total en hectáreas debe ser un valor numérico.',
            'area_total_hectareas.gt' => 'El área total en hectáreas debe ser mayor a cero.',
            'estado.in' => 'El estado de la finca debe ser activa o inactiva.',
            'fecha_registro.date' => 'La fecha de registro no tiene un formato válido.',
        ];

        return $MensajesError;
    }
}
