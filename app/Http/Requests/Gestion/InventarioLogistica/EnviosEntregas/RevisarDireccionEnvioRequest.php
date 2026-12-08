<?php

namespace App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas;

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

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'revision_direccion' => ['required', 'in:confirmada,por_corregir'],
            'direccion' => ['exclude_if:revision_direccion,por_corregir', 'required', 'string', 'min:8', 'max:255'],
            'departamento' => ['exclude_if:revision_direccion,por_corregir', 'required', 'string', 'min:2', 'max:100'],
            'provincia' => ['exclude_if:revision_direccion,por_corregir', 'required', 'string', 'min:2', 'max:100'],
            'distrito' => ['exclude_if:revision_direccion,por_corregir', 'required', 'string', 'min:2', 'max:100'],
            'telefono' => ['exclude_if:revision_direccion,por_corregir', 'required', 'string', 'max:30', 'regex:/^\+?(?:[ ()-]*[0-9]){7,15}[ ()-]*$/D'],
            'referencia' => ['exclude_if:revision_direccion,por_corregir', 'nullable', 'string', 'max:500'],
        ];
    }
}
