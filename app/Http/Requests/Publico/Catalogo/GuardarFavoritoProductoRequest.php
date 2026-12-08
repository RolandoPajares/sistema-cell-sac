<?php

namespace App\Http\Requests\Publico\Catalogo;

use Illuminate\Foundation\Http\FormRequest;

/** Valida el producto solicitado antes de crear el favorito ORM. */
class GuardarFavoritoProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:productos,id'],
        ];
    }
}
