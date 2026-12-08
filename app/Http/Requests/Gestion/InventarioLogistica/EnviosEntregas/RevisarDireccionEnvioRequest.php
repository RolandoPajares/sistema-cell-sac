<?php

namespace App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas;

use App\Rules\CelularPeruano;
use App\Rules\DireccionEntrega;
use App\Rules\UbicacionEntrega;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Foundation\Http\FormRequest;

final class RevisarDireccionEnvioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && app(ServicioAutorizacion::class)->allows($this->user(), $this->permisoEdicion());
    }

    public function permisoEdicion(): string
    {
        return $this->routeIs('management.orders.shipment.address.update')
            ? 'gestion.pedidos.actualizar'
            : 'gestion.inventario.ajustar';
    }

    /** @return array<string, list<string|CelularPeruano|DireccionEntrega|UbicacionEntrega>> */
    public function rules(): array
    {
        return [
            'revision_direccion' => ['required', 'in:confirmada,por_corregir'],
            'direccion' => ['bail', 'exclude_if:revision_direccion,por_corregir', 'required', 'string', 'max:255', new DireccionEntrega],
            'departamento' => ['bail', 'exclude_if:revision_direccion,por_corregir', 'required', 'string', 'max:100', new UbicacionEntrega],
            'provincia' => ['bail', 'exclude_if:revision_direccion,por_corregir', 'required', 'string', 'max:100', new UbicacionEntrega],
            'distrito' => ['bail', 'exclude_if:revision_direccion,por_corregir', 'required', 'string', 'max:100', new UbicacionEntrega],
            'telefono' => ['bail', 'exclude_if:revision_direccion,por_corregir', 'required', 'string', 'max:21', new CelularPeruano],
            'referencia' => ['exclude_if:revision_direccion,por_corregir', 'nullable', 'string', 'max:500'],
        ];
    }
}
