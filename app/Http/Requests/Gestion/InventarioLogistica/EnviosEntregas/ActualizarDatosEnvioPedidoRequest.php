<?php

namespace App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas;

use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Foundation\Http\FormRequest;

final class ActualizarDatosEnvioPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && app(ServicioAutorizacion::class)->allows($this->user(), $this->permisoEdicion());
    }

    public function permisoEdicion(): string
    {
        return $this->routeIs('management.orders.shipment.update')
            ? 'gestion.pedidos.actualizar'
            : 'gestion.inventario.ajustar';
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'transportista' => ['required', 'string', 'max:120'],
            'numero_seguimiento' => ['nullable', 'string', 'max:160'],
            'servicio' => ['nullable', 'string', 'max:120'],
            'estimado_entrega_en' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'numero_seguimiento' => 'guía del transportista',
            'estimado_entrega_en' => 'fecha estimada de entrega',
        ];
    }
}
