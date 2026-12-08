<?php

namespace App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas;

use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Gestion\InventarioLogistica\EnviosEntregas\ServicioEnviosPedidos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Define la responsabilidad de la clase ActualizarEstadoEnvioPedidoRequest dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
final class ActualizarEstadoEnvioPedidoRequest extends FormRequest
{
    /**
     * Determina si la operación cumple las condiciones de autorización o validación.
     *
     * @return bool Resultado de la operación.
     */
    // Comprueba si el usuario actual tiene autorizacion para enviar esta solicitud.
    public function authorize(): bool
    {
        return $this->user() !== null && app(ServicioAutorizacion::class)->allows($this->user(), $this->permisoEdicion());
    }

    public function permisoEdicion(): string
    {
        return $this->routeIs('management.orders.shipment.status.update')
            ? 'gestion.pedidos.actualizar'
            : 'gestion.inventario.ajustar';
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
            // Valida el campo 'estado' con las reglas definidas en la instruccion siguiente.
            'estado' => ['required', Rule::in(ServicioEnviosPedidos::estados())],
            // Valida el campo 'descripcion' con las reglas definidas en la instruccion siguiente.
            'descripcion' => ['required_if:estado,incidencia', 'nullable', 'string', 'max:500'],
            // Valida el campo 'identificador_externo' con las reglas definidas en la instruccion siguiente.
            'identificador_externo' => ['nullable', 'string', 'max:160', 'regex:/\A[A-Za-z0-9._:-]+\z/'],
            // Valida el campo 'ocurrido_en' con las reglas definidas en la instruccion siguiente.
            'ocurrido_en' => ['nullable', 'date', 'before_or_equal:now'],
            'constancia_entrega' => ['required_if:estado,entregado', 'nullable', 'string', 'min:5', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'descripcion.required_if' => 'Describe qué ocurrió para registrar la incidencia.',
            'ocurrido_en.before_or_equal' => 'La fecha del movimiento no puede estar en el futuro.',
        ];
    }
}
