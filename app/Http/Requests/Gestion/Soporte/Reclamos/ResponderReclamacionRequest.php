<?php

namespace App\Http\Requests\Gestion\Soporte\Reclamos;

use Illuminate\Foundation\Http\FormRequest;

final class ResponderReclamacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['respuesta' => ['required', 'string', 'max:10000'], 'acciones_adoptadas' => ['required', 'string', 'max:5000'], 'comunicada' => ['nullable', 'boolean']];
    }
}
