<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IngresarPeticion extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación aplicables a la petición de ingreso.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ReglasValidacion = [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];

        return $ReglasValidacion;
    }

    /**
     * Mensajes de error personalizados en español.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $MensajesPersonalizados = [
            'email.required' => 'El correo electrónico es un campo obligatorio.',
            'email.email' => 'El correo electrónico debe ser una dirección de correo válida.',
            'password.required' => 'La contraseña de acceso es obligatoria.',
        ];

        return $MensajesPersonalizados;
    }
}
