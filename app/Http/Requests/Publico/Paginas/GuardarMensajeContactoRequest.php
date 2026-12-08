<?php

namespace App\Http\Requests\Publico\Paginas;

use App\Rules\CelularPeruano;
use App\Rules\NombreCompleto;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Define la responsabilidad de la clase GuardarMensajeContactoRequest dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class GuardarMensajeContactoRequest extends FormRequest
{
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
            // Valida el campo 'nombre' con las reglas definidas en la instruccion siguiente.
            'nombre' => ['bail', 'required', 'string', 'max:120', new NombreCompleto],
            // Valida el campo 'contacto' con las reglas definidas en la instruccion siguiente.
            'contacto' => [
                'bail', 'required', 'string', 'max:160',
                function (string $attribute, string $contacto, Closure $fail): void {
                    if (! CelularPeruano::esValido($contacto) && filter_var($contacto, FILTER_VALIDATE_EMAIL) === false) {
                        $fail('Escribe un correo electrónico válido o un celular peruano de 9 dígitos que empiece en 9.');
                    }
                },
            ],
            // Valida el campo 'mensaje' con las reglas definidas en la instruccion siguiente.
            'mensaje' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'nombre', 'contacto' => 'correo o teléfono', 'mensaje' => 'mensaje'];
    }
}
