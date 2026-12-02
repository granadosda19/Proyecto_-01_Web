<?php

namespace App\Http\Requests;

use App\Models\Finca;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ActualizarFincaPeticion extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para actualizar una finca.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $IdFinca = $this->route('id');

        $ReglasValidacion = [
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('fincas', 'codigo')->ignore($IdFinca),
            ],
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'ubicacion' => ['nullable', 'string', 'max:1000'],
            'area_total_hectareas' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'estado' => ['sometimes', 'string', 'in:activa,inactiva'],
            'fecha_registro' => ['sometimes', 'date'],
        ];

        return $ReglasValidacion;
    }

    /**
     * Validaciones adicionales de integridad de área respecto a los lotes hijos.
     */
    public function withValidator(Validator $Validador): void
    {
        $Validador->after(function (Validator $ValidadorActual) {
            if (!$this->has('area_total_hectareas')) {
                return;
            }

            $IdFinca = $this->route('id');
            $FincaEncontrada = Finca::find($IdFinca);

            if (!$FincaEncontrada) {
                return;
            }

            $AreaNueva = round((float) $this->input('area_total_hectareas'), 2);
            $AreaOcupadaLotes = round($FincaEncontrada->CalcularAreaOcupadaLotes(), 2);

            if ($AreaNueva < $AreaOcupadaLotes) {
                $ValidadorActual->errors()->add(
                    'area_total_hectareas',
                    "El área total de la finca ({$AreaNueva} ha) no puede ser menor que la suma de las áreas de sus lotes registrados ({$AreaOcupadaLotes} ha)."
                );
            }
        });
    }

    /**
     * Mensajes de validación en español.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $MensajesError = [
            'codigo.required' => 'El código de la finca no puede estar vacío.',
            'codigo.unique' => 'Ya existe otra finca registrada con ese código.',
            'codigo.max' => 'El código de la finca no debe exceder 50 caracteres.',
            'nombre.required' => 'El nombre de la finca no puede estar vacío.',
            'nombre.max' => 'El nombre de la finca no debe exceder 255 caracteres.',
            'area_total_hectareas.required' => 'El área total en hectáreas no puede estar vacía.',
            'area_total_hectareas.numeric' => 'El área total en hectáreas debe ser un valor numérico.',
            'area_total_hectareas.gt' => 'El área total en hectáreas debe ser mayor a cero.',
            'estado.in' => 'El estado de la finca debe ser activa o inactiva.',
            'fecha_registro.date' => 'La fecha de registro no tiene un formato válido.',
        ];

        return $MensajesError;
    }
}
