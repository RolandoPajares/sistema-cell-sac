<?php

namespace App\Http\Requests\Publico\Paginas;

use Illuminate\Foundation\Http\FormRequest;

final class GuardarReclamacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombres_apellidos' => ['required', 'string', 'max:180'], 'tipo_documento' => ['required', 'in:DNI,CE'], 'numero_documento' => ['required', 'string', 'max:30'],
            'celular' => ['required', 'string', 'max:30'], 'correo_electronico' => ['required', 'email', 'max:180'], 'domicilio' => ['required', 'string', 'max:255'],
            'es_menor_edad' => ['nullable', 'boolean'], 'representante_nombres' => ['required_if:es_menor_edad,1', 'nullable', 'string', 'max:180'],
            'representante_tipo_documento' => ['required_if:es_menor_edad,1', 'nullable', 'in:DNI,CE'], 'representante_numero_documento' => ['required_if:es_menor_edad,1', 'nullable', 'string', 'max:30'],
            'tipo' => ['required', 'in:reclamo,queja'], 'bien_tipo' => ['required', 'in:producto,servicio'], 'bien_descripcion' => ['required', 'string', 'max:255'],
            'monto_reclamado' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'], 'detalle' => ['required', 'string', 'max:5000'], 'solucion_solicitada' => ['required', 'string', 'max:3000'],
            'conformidad' => ['accepted'], 'enviar_copia' => ['nullable', 'boolean'],
        ];
    }
}
