<?php

namespace App\Http\Requests;

use App\Models\Lote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrarSeccionPeticion extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para registrar una sección.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ReglasValidacion = [
            'lote_id' => ['required', 'integer', Rule::exists('lotes', 'id')->whereNull('deleted_at')],
            'codigo' => ['required', 'string', 'max:50', 'unique:secciones,codigo'],
            'nombre' => ['required', 'string', 'max:255'],
            'area_total_hectareas' => ['required', 'numeric', 'gt:0'],
            'estado_utilizacion' => ['sometimes', 'string', 'in:disponible,sin_preparar,en_preparacion,preparada,en_produccion'],
            'fecha_registro' => ['sometimes', 'date'],
        ];

        return $ReglasValidacion;
    }

    /**
     * Validaciones de negocio:
     * 1. El área de la sección no debe superar el área disponible del lote padre.
     * 2. Una sección sin área sembrada no puede registrarse en estado en_produccion.
     */
    public function withValidator(Validator $Validador): void
    {
        $Validador->after(function (Validator $ValidadorActual) {
            if ($this->input('estado_utilizacion') === 'en_produccion') {
                $ValidadorActual->errors()->add(
                    'estado_utilizacion',
                    'Una sección sin área sembrada no puede registrarse en estado de producción.'
                );
            }

            if (!$this->filled('lote_id') || !$this->filled('area_total_hectareas')) {
                return;
            }

            $LotePadre = Lote::find($this->input('lote_id'));
            if (!$LotePadre) {
                return;
            }

            $AreaNueva = round((float) $this->input('area_total_hectareas'), 2);
            $AreaDisponible = round($LotePadre->CalcularAreaDisponible(), 2);

            if ($AreaNueva > $AreaDisponible) {
                $ValidadorActual->errors()->add(
                    'area_total_hectareas',
                    "El área de la sección ({$AreaNueva} ha) supera el área disponible del lote ({$AreaDisponible} ha)."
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
            'lote_id.required' => 'El lote asociado es obligatorio.',
            'lote_id.integer' => 'El identificador del lote debe ser un número entero.',
            'lote_id.exists' => 'El lote especificado no existe o fue eliminado.',
            'codigo.required' => 'El código de la sección es obligatorio.',
            'codigo.unique' => 'Ya existe una sección registrada con ese código.',
            'codigo.max' => 'El código de la sección no debe exceder 50 caracteres.',
            'nombre.required' => 'El nombre o descripción de la sección es obligatorio.',
            'nombre.max' => 'El nombre de la sección no debe exceder 255 caracteres.',
            'area_total_hectareas.required' => 'El área total en hectáreas de la sección es obligatoria.',
            'area_total_hectareas.numeric' => 'El área total en hectáreas debe ser un valor numérico.',
            'area_total_hectareas.gt' => 'El área total en hectáreas debe ser mayor a cero.',
            'estado_utilizacion.in' => 'El estado de utilización debe ser: disponible, sin_preparar, en_preparacion, preparada o en_produccion.',
            'fecha_registro.date' => 'La fecha de registro no tiene un formato válido.',
        ];

        return $MensajesError;
    }
}
