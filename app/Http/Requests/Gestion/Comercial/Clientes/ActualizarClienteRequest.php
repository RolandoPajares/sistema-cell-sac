<?php

namespace App\Http\Requests\Gestion\Comercial\Clientes;

use Illuminate\Validation\Rule;

/**
 * Define la responsabilidad de la clase ActualizarClienteRequest dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class ActualizarClienteRequest extends GuardarClienteRequest
{
    /**
     * Define la configuración de validación utilizada por el componente.
     *
     * @return array Resultado de la operación.
     */
    // Define las reglas que validan todos los campos recibidos por este formulario.
    public function rules(): array
    {
        $customer = $this->route('customer');

        return array_replace(parent::rules(), [
            'documento' => ['required', 'string', 'max:20', Rule::unique('clientes', 'documento')->ignore($customer)],
        ]);
    }
}
