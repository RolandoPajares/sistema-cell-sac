<?php

namespace App\Http\Requests\Publico\Paginas;

use App\Rules\CelularPeruano;
use App\Rules\NombreCompleto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GuardarReclamacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $esMenor = $this->boolean('es_menor_edad');
        $representante = [Rule::excludeIf(! $esMenor), 'required', 'string'];

        return [
            'nombres_apellidos' => ['bail', 'required', 'string', 'max:180', new NombreCompleto],
            'tipo_documento' => ['required', 'in:DNI,CE'],
            'numero_documento' => ['required', 'string', $this->reglaNumeroDocumento('tipo_documento')],
            'celular' => ['bail', 'required', 'string', 'max:21', new CelularPeruano],
            'correo_electronico' => ['bail', 'required', 'string', 'max:180', 'email:filter'],
            'domicilio' => ['required', 'string', 'max:255'],
            'es_menor_edad' => ['nullable', 'boolean'],
            'representante_nombres' => ['bail', ...$representante, 'max:180', new NombreCompleto],
            'representante_tipo_documento' => [...$representante, 'in:DNI,CE'],
            'representante_numero_documento' => [...$representante, $this->reglaNumeroDocumento('representante_tipo_documento')],
            'tipo' => ['required', 'in:reclamo,queja'],
            'bien_tipo' => ['required', 'in:producto,servicio'],
            'bien_descripcion' => ['required', 'string', 'max:255'],
            'monto_reclamado' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'detalle' => ['required', 'string', 'max:5000'],
            'solucion_solicitada' => ['required', 'string', 'max:3000'],
            'conformidad' => ['accepted'],
            'enviar_copia' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombres_apellidos' => 'nombres y apellidos',
            'tipo_documento' => 'tipo de documento',
            'numero_documento' => 'número de documento',
            'correo_electronico' => 'correo electrónico',
            'es_menor_edad' => 'declaración de menor de edad',
            'representante_nombres' => 'nombre del representante',
            'representante_tipo_documento' => 'tipo de documento del representante',
            'representante_numero_documento' => 'número de documento del representante',
            'bien_tipo' => 'tipo de bien',
            'bien_descripcion' => 'descripción del bien o servicio',
            'monto_reclamado' => 'monto reclamado',
            'solucion_solicitada' => 'solución solicitada',
        ];
    }

    private function reglaNumeroDocumento(string $campoTipo): string
    {
        return $this->input($campoTipo) === 'DNI' ? 'digits:8' : 'digits_between:9,11';
    }
}
