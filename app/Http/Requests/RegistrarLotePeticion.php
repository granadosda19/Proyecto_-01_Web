<?php

namespace App\Http\Requests;

use App\Models\Finca;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrarLotePeticion extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para registrar un lote.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $EsRutaAnidada = !is_null($this->route('id'));

        $ReglasValidacion = [
            'finca_id' => $EsRutaAnidada
                ? ['sometimes', 'integer']
                : ['required', 'integer', Rule::exists('fincas', 'id')->whereNull('deleted_at')],
            'codigo' => ['required', 'string', 'max:50', 'unique:lotes,codigo'],
            'nombre' => ['required', 'string', 'max:255'],
            'area_total_hectareas' => ['required', 'numeric', 'gt:0'],
            'estado' => ['sometimes', 'string', 'in:activo,inactivo'],
        ];

        return $ReglasValidacion;
    }

    /**
     * Validación de regla de negocio: el área del lote no debe superar el área disponible de la finca.
     */
    public function withValidator(Validator $Validador): void
    {
        $Validador->after(function (Validator $ValidadorActual) {
            $IdFinca = $this->route('id') ?? $this->input('finca_id');

            if (!$IdFinca || !$this->filled('area_total_hectareas')) {
                return;
            }

            $FincaPadre = Finca::find($IdFinca);
            if (!$FincaPadre) {
                return;
            }

            $AreaNueva = round((float) $this->input('area_total_hectareas'), 2);
            $AreaDisponible = round($FincaPadre->CalcularAreaDisponible(), 2);

            if ($AreaNueva > $AreaDisponible) {
                $ValidadorActual->errors()->add(
                    'area_total_hectareas',
                    "El área del lote ({$AreaNueva} ha) supera el área disponible de la finca ({$AreaDisponible} ha)."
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
            'finca_id.required' => 'La finca asociada es obligatoria.',
            'finca_id.integer' => 'El identificador de la finca debe ser un número entero.',
            'finca_id.exists' => 'La finca especificada no existe o fue eliminada.',
            'codigo.required' => 'El código del lote es obligatorio.',
            'codigo.unique' => 'Ya existe un lote registrado con ese código.',
            'codigo.max' => 'El código del lote no debe exceder 50 caracteres.',
            'nombre.required' => 'El nombre o descripción del lote es obligatorio.',
            'nombre.max' => 'El nombre del lote no debe exceder 255 caracteres.',
            'area_total_hectareas.required' => 'El área total en hectáreas del lote es obligatoria.',
            'area_total_hectareas.numeric' => 'El área total en hectáreas debe ser un valor numérico.',
            'area_total_hectareas.gt' => 'El área total en hectáreas debe ser mayor a cero.',
            'estado.in' => 'El estado del lote debe ser activo o inactivo.',
        ];

        return $MensajesError;
    }
}
