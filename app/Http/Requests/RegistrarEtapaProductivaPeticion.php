<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarEtapaProductivaPeticion extends FormRequest
{
    /**
     * Determinar si el usuario está autorizado para realizar esta solicitud.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para registrar una etapa productiva.
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255', 'unique:etapas_productivas,nombre'],
            'descripcion' => ['nullable', 'string'],
            'orden_secuencial' => ['nullable', 'integer', 'min:1'],
            'activo' => ['nullable', 'boolean'],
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
