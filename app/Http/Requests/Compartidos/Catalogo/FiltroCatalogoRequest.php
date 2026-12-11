<?php

namespace App\Http\Requests\Compartidos\Catalogo;

use App\Models\Catalogo\Categoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FiltroCatalogoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $category = $this->route('category');
        if ($category instanceof Categoria) {
            $this->merge(['categoria' => (string) $category->getKey()]);
        }

        // Normaliza marca para que el servicio reciba siempre una lista de valores.
        if ($this->filled('marca') && ! is_array($this->input('marca'))) {
            $this->merge(['marca' => [$this->input('marca')]]);
        }
    }

    public function authorize(): bool
    {
        // El listado es público; las reglas siguientes protegen y limitan los filtros recibidos.
        return true;
    }

    public function rules(): array
    {
        // Valida q, que contiene el texto escrito por el usuario, antes de ejecutar la consulta.
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:120'],
            'categoria' => ['sometimes', 'nullable', 'integer', Rule::exists('categorias', 'id')->where('activo', true)],
            'marca' => ['sometimes', 'nullable', 'array', 'max:20'],
            'marca.*' => ['string', 'max:80'],
            'min' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'max' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'orden' => ['sometimes', 'nullable', Rule::in(['precio_asc', 'precio_desc', 'nuevo', 'nombre'])],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'atributos' => ['sometimes', 'array', 'max:10'],
            'atributos.*' => ['array', 'max:20'],
            'atributos.*.*' => ['integer', 'distinct'],
        ];
    }

    public function after(): array
    {
        // Valida coherencia de precios y que los atributos pertenezcan a filtros activos.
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
