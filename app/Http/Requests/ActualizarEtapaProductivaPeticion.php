<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarEtapaProductivaPeticion extends FormRequest
{
    /**
     * Determinar si el usuario está autorizado para realizar esta solicitud.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para actualizar una etapa productiva.
     */
    public function rules(): array
    {
        $IdEtapa = $this->route('id');

        return [
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('etapas_productivas', 'nombre')->ignore($IdEtapa),
            ],
            'descripcion' => ['sometimes', 'nullable', 'string'],
            'orden_secuencial' => ['sometimes', 'integer', 'min:1'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Mensajes de validación en español.
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la etapa productiva es obligatorio.',
            'nombre.string' => 'El nombre de la etapa productiva debe ser texto.',
            'nombre.max' => 'El nombre de la etapa productiva no puede superar los 255 caracteres.',
            'nombre.unique' => 'Ya existe una etapa productiva con ese nombre.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'orden_secuencial.integer' => 'El orden secuencial debe ser un número entero.',
            'orden_secuencial.min' => 'El orden secuencial debe ser mayor o igual a 1.',
            'activo.boolean' => 'El campo activo debe ser verdadero o falso.',
        ];
    }
}
