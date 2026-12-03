<?php

namespace App\Http\Requests\Compartidos\Catalogo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Define la responsabilidad de la clase FiltroCatalogoRequest dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class FiltroCatalogoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('marca') && ! is_array($this->input('marca'))) {
            $this->merge(['marca' => [$this->input('marca')]]);
        }
    }

    /**
     * Determina si la operación cumple las condiciones de autorización o validación.
     *
     * @return bool Resultado de la operación.
     */
    // Comprueba si el usuario actual tiene autorizacion para enviar esta solicitud.
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define la configuración de validación utilizada por el componente.
     *
     * @return array Resultado de la operación.
     */
    // Define las reglas que validan todos los campos recibidos por este formulario.
    public function rules(): array
    {
        return [
            // Valida el campo 'q' con las reglas definidas en la instruccion siguiente.
            'q' => ['sometimes', 'nullable', 'string', 'max:120'],
            // Valida el campo 'categoria' con las reglas definidas en la instruccion siguiente.
            'categoria' => ['sometimes', 'nullable', 'integer', 'exists:categorias,id'],
            // Valida el campo 'marca' con las reglas definidas en la instruccion siguiente.
            'marca' => ['sometimes', 'nullable', 'array', 'max:20'],
            'marca.*' => ['string', 'max:80'],
            // Valida el campo 'min' con las reglas definidas en la instruccion siguiente.
            'min' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            // Valida el campo 'max' con las reglas definidas en la instruccion siguiente.
            'max' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            // Valida el campo 'orden' con las reglas definidas en la instruccion siguiente.
            'orden' => ['sometimes', 'nullable', Rule::in(['precio_asc', 'precio_desc', 'nuevo', 'nombre'])],
            // Valida el campo 'per_page' con las reglas definidas en la instruccion siguiente.
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'atributos' => ['sometimes', 'array', 'max:10'],
            'atributos.*' => ['array', 'max:20'],
            'atributos.*.*' => ['integer', 'distinct'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->filled('min') && $this->filled('max')
                && (float) $this->input('max') < (float) $this->input('min')) {
                $validator->errors()->add('max', 'El precio máximo debe ser mayor o igual al mínimo.');

                return;
            }

            if (! Schema::hasTable('atributo_valores')) {
                return;
            }

            foreach ((array) $this->input('atributos', []) as $atributoId => $valores) {
                $attribute = filter_var($atributoId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($attribute === false || ! DB::table('atributos')->where('id', $attribute)
                    ->where('activo', true)->where('filtrable', true)->exists()) {
                    $validator->errors()->add('atributos', 'El atributo seleccionado no está disponible.');

                    return;
                }
                $ids = collect((array) $valores)->map(fn (mixed $valor): int => (int) $valor)->filter()->unique();
                $validos = DB::table('atributo_valores')->where('atributo_id', $attribute)
                    ->where('activo', true)->whereIn('id', $ids)->count();

                if ($validos !== $ids->count()) {
                    $validator->errors()->add('atributos', 'Uno o más valores no pertenecen al atributo seleccionado.');

                    return;
                }
            }
        }];
    }
}
