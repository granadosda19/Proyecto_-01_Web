<?php

namespace App\Http\Requests;

use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ActualizarLotePeticion extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para actualizar un lote.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $IdLote = $this->route('id');

        $ReglasValidacion = [
            'finca_id' => ['sometimes', 'required', 'integer', Rule::exists('fincas', 'id')->whereNull('deleted_at')],
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('lotes', 'codigo')->ignore($IdLote),
            ],
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'area_total_hectareas' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'estado' => ['sometimes', 'string', 'in:activo,inactivo'],
        ];

        return $ReglasValidacion;
    }

    /**
     * Validaciones de integridad de área respecto a la finca padre y las secciones hijas.
     */
    public function withValidator(Validator $Validador): void
    {
        $Validador->after(function (Validator $ValidadorActual) {
            $IdLote = $this->route('id');
            $LoteActual = Lote::find($IdLote);

            if (!$LoteActual) {
                return;
            }

            $IdFincaDestino = $this->input('finca_id', $LoteActual->finca_id);
            $FincaDestino = Finca::find($IdFincaDestino);
            $AreaNueva = round((float) $this->input('area_total_hectareas', $LoteActual->area_total_hectareas), 2);

            if ($FincaDestino) {
                $AreaOcupadaOtros = round(
                    (float) $FincaDestino->Lotes()->where('id', '!=', $LoteActual->id)->sum('area_total_hectareas'),
                    2
                );
                $AreaDisponibleFinca = round((float) $FincaDestino->area_total_hectareas - $AreaOcupadaOtros, 2);

                if ($AreaNueva > $AreaDisponibleFinca) {
                    $ValidadorActual->errors()->add(
                        'area_total_hectareas',
                        "El área del lote ({$AreaNueva} ha) supera el área disponible en la finca destino ({$AreaDisponibleFinca} ha)."
                    );
                }
            }

            if ($this->has('area_total_hectareas')) {
                $AreaOcupadaSecciones = round($LoteActual->CalcularAreaOcupadaSecciones(), 2);

                if ($AreaNueva < $AreaOcupadaSecciones) {
                    $ValidadorActual->errors()->add(
                        'area_total_hectareas',
                        "El área total del lote ({$AreaNueva} ha) no puede ser menor que la suma de las áreas de sus secciones registradas ({$AreaOcupadaSecciones} ha)."
                    );
                }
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
            'finca_id.required' => 'La finca asociada no puede estar vacía.',
            'finca_id.integer' => 'El identificador de la finca debe ser un número entero.',
            'finca_id.exists' => 'La finca especificada no existe o fue eliminada.',
            'codigo.required' => 'El código del lote no puede estar vacío.',
            'codigo.unique' => 'Ya existe otro lote registrado con ese código.',
            'codigo.max' => 'El código del lote no debe exceder 50 caracteres.',
            'nombre.required' => 'El nombre del lote no puede estar vacío.',
            'nombre.max' => 'El nombre del lote no debe exceder 255 caracteres.',
            'area_total_hectareas.required' => 'El área total en hectáreas no puede estar vacía.',
            'area_total_hectareas.numeric' => 'El área total en hectáreas debe ser un valor numérico.',
            'area_total_hectareas.gt' => 'El área total en hectáreas debe ser mayor a cero.',
            'estado.in' => 'El estado del lote debe ser activo o inactivo.',
        ];

        return $MensajesError;
    }
}
