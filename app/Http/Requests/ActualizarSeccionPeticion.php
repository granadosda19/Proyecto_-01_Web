<?php

namespace App\Http\Requests;

use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ActualizarSeccionPeticion extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación para actualizar una sección.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $IdSeccion = $this->route('id');

        $ReglasValidacion = [
            'lote_id' => ['sometimes', 'required', 'integer', Rule::exists('lotes', 'id')->whereNull('deleted_at')],
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('secciones', 'codigo')->ignore($IdSeccion),
            ],
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'area_total_hectareas' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'estado_utilizacion' => ['sometimes', 'string', 'in:disponible,sin_preparar,en_preparacion,preparada,en_produccion'],
            'fecha_registro' => ['sometimes', 'date'],
        ];

        return $ReglasValidacion;
    }

    /**
     * Validaciones de negocio al actualizar la sección:
     * 1. No superar el área disponible del lote destino.
     * 2. No reducir el área por debajo del área ya comprometida en su distribución.
     * 3. No marcar como en_produccion si no tiene área sembrada.
     */
    public function withValidator(Validator $Validador): void
    {
        $Validador->after(function (Validator $ValidadorActual) {
            $IdSeccion = $this->route('id');
            $SeccionActual = Seccion::with('DistribucionArea')->find($IdSeccion);

            if (!$SeccionActual) {
                return;
            }

            if ($this->input('estado_utilizacion') === 'en_produccion' && !$SeccionActual->TieneAreaSembrada()) {
                $ValidadorActual->errors()->add(
                    'estado_utilizacion',
                    'Una sección sin área sembrada no puede pasar a estado de producción.'
                );
            }

            $IdLoteDestino = $this->input('lote_id', $SeccionActual->lote_id);
            $LoteDestino = Lote::find($IdLoteDestino);
            $AreaNueva = round((float) $this->input('area_total_hectareas', $SeccionActual->area_total_hectareas), 2);

            if ($LoteDestino) {
                $AreaOcupadaOtras = round(
                    (float) $LoteDestino->Secciones()->where('id', '!=', $SeccionActual->id)->sum('area_total_hectareas'),
                    2
                );
                $AreaDisponibleLote = round((float) $LoteDestino->area_total_hectareas - $AreaOcupadaOtras, 2);

                if ($AreaNueva > $AreaDisponibleLote) {
                    $ValidadorActual->errors()->add(
                        'area_total_hectareas',
                        "El área de la sección ({$AreaNueva} ha) supera el área disponible del lote destino ({$AreaDisponibleLote} ha)."
                    );
                }
            }

            if ($this->has('area_total_hectareas') && $SeccionActual->DistribucionArea) {
                $Distribucion = $SeccionActual->DistribucionArea;
                $AreaComprometida = round(
                    (float) $Distribucion->area_sin_preparar +
                    (float) $Distribucion->area_preparada +
                    (float) $Distribucion->area_sembrada,
                    2
                );

                if ($AreaNueva < $AreaComprometida) {
                    $ValidadorActual->errors()->add(
                        'area_total_hectareas',
                        "El área total de la sección ({$AreaNueva} ha) no puede ser menor que el área ya comprometida en preparación o siembra ({$AreaComprometida} ha)."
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
            'lote_id.required' => 'El lote asociado no puede estar vacío.',
            'lote_id.integer' => 'El identificador del lote debe ser un número entero.',
            'lote_id.exists' => 'El lote especificado no existe o fue eliminado.',
            'codigo.required' => 'El código de la sección no puede estar vacío.',
            'codigo.unique' => 'Ya existe otra sección registrada con ese código.',
            'codigo.max' => 'El código de la sección no debe exceder 50 caracteres.',
            'nombre.required' => 'El nombre de la sección no puede estar vacío.',
            'nombre.max' => 'El nombre de la sección no debe exceder 255 caracteres.',
            'area_total_hectareas.required' => 'El área total en hectáreas no puede estar vacía.',
            'area_total_hectareas.numeric' => 'El área total en hectáreas debe ser un valor numérico.',
            'area_total_hectareas.gt' => 'El área total en hectáreas debe ser mayor a cero.',
            'estado_utilizacion.in' => 'El estado de utilización debe ser: disponible, sin_preparar, en_preparacion, preparada o en_produccion.',
            'fecha_registro.date' => 'La fecha de registro no tiene un formato válido.',
        ];

        return $MensajesError;
    }
}
