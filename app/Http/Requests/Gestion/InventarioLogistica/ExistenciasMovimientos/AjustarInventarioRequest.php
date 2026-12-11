<?php

namespace App\Http\Requests\Gestion\InventarioLogistica\ExistenciasMovimientos;

use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Gestion\InventarioLogistica\ServicioInventario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Define la responsabilidad de la clase AjustarInventarioRequest dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class AjustarInventarioRequest extends FormRequest
{
    /**
     * Determina si la operación cumple las condiciones de autorización o validación.
     *
     * @return bool Resultado de la operación.
     */
    // Comprueba si el usuario actual tiene autorizacion para enviar esta solicitud.
    public function authorize(): bool
    {
        return $this->user() !== null && app(ServicioAutorizacion::class)->allowsRoute($this);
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
            // Valida el campo 'producto_id' con las reglas definidas en la instruccion siguiente.
            'producto_id' => [Rule::requiredIf($this->routeIs('legacy.admin.inventory.store')), 'integer', 'exists:productos,id'],
            // Valida el campo 'almacen_id' con las reglas definidas en la instruccion siguiente.
            'almacen_id' => [Rule::requiredIf($this->filled('variante_id') || $this->has('almacen_id')), 'integer', 'exists:almacenes,id'],
            // Valida el campo 'variante_id' con las reglas definidas en la instruccion siguiente.
            'variante_id' => ['nullable', 'integer', 'exists:variantes_productos,id'],
            // Valida el campo 'tipo_movimiento' con las reglas definidas en la instruccion siguiente.
            'tipo_movimiento' => ['required', Rule::in(['entrada', 'salida', 'ajuste'])],
            // Valida el campo 'cantidad' con las reglas definidas en la instruccion siguiente.
            'cantidad' => ['required', 'integer', $this->input('tipo_movimiento') === 'ajuste' ? 'min:0' : 'min:1', 'max:'.ServicioInventario::MAX_EXISTENCIAS_PRODUCTO],
            // Valida el campo 'notas' con las reglas definidas en la instruccion siguiente.
            'notas' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'producto_id.required' => 'Selecciona el producto del movimiento.',
            'producto_id.integer' => 'Selecciona un producto válido.',
            'producto_id.exists' => 'El producto seleccionado no existe.',
            'almacen_id.required' => 'Selecciona el almacén donde se registrará el movimiento.',
            'almacen_id.integer' => 'Selecciona un almacén válido.',
            'almacen_id.exists' => 'El almacén seleccionado no existe.',
            'variante_id.integer' => 'Selecciona una variante válida.',
            'variante_id.exists' => 'La variante seleccionada no existe.',
            'tipo_movimiento.required' => 'Selecciona el tipo de movimiento.',
            'tipo_movimiento.in' => 'Selecciona un tipo de movimiento válido.',
            'cantidad.required' => 'Ingresa la cantidad del movimiento.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad no puede ser menor que el mínimo permitido.',
            'cantidad.max' => 'La cantidad supera el máximo de existencias permitido.',
            'notas.required' => 'Ingresa el motivo u observación.',
            'notas.string' => 'Ingresa un motivo u observación válido.',
            'notas.max' => 'El motivo u observación no puede superar los 500 caracteres.',
        ];
    }
}
