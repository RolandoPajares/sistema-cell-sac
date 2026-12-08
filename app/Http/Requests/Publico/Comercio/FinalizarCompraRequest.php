<?php

namespace App\Http\Requests\Publico\Comercio;

use App\Rules\CelularPeruano;
use App\Rules\DireccionEntrega;
use App\Rules\NombreCompleto;
use App\Rules\UbicacionEntrega;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Publico\Comercio\ServicioMercadoPago;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Define la responsabilidad de la clase FinalizarCompraRequest dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class FinalizarCompraRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    // Comprueba si el usuario actual tiene autorizacion para enviar esta solicitud.
    public function authorize(): bool
    {
        if ($this->user() === null) {
            return $this->session()->has('cart');
        }

        return ($this->user()->can('gestion.cotizaciones.consultar') || $this->user()->can('gestion.pedidos.consultar'))
            || app(ServicioAutorizacion::class)->allows($this->user(), 'gestion.pedidos.crear');
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $invitado = Rule::requiredIf($this->user() === null);
        $registrarPago = Schema::hasTable('medios_pago') && Schema::hasTable('pagos');
        $medioManualDisponible = $registrarPago && DB::table('medios_pago')
            ->where('activo', true)->where('codigo', '!=', ServicioMercadoPago::CODIGO)->exists();
        $medioDisponible = $registrarPago
            ? Rule::exists('medios_pago', 'id')->where(function (Builder $query): void {
                $query->where(function (Builder $medios): void {
                    $medios->where('activo', true)->where('codigo', '!=', ServicioMercadoPago::CODIGO);
                    if (app(ServicioMercadoPago::class)->disponible()) {
                        $medios->orWhere('codigo', ServicioMercadoPago::CODIGO);
                    }
                });
            })
            : 'prohibited';

        return [
            'checkout_token' => [
                'bail', 'required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/D',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $sessionToken = $this->session()->get('checkout_token');
                    if (! is_string($value) || ! is_string($sessionToken) || ! hash_equals($sessionToken, $value)) {
                        $fail('La solicitud de compra ha vencido; vuelve a revisar el carrito.');
                    }
                },
            ],
            'nombre' => ['bail', $invitado, 'nullable', 'string', 'max:160', new NombreCompleto],
            'correo' => ['bail', $invitado, 'nullable', 'string', 'max:160', 'email:filter'],
            'telefono' => ['bail', $invitado, 'required_with:departamento,provincia,distrito,referencia', 'nullable', 'string', 'max:21', new CelularPeruano],
            'direccion' => ['bail', $invitado, 'required_with:departamento,provincia,distrito,telefono,referencia', 'nullable', 'string', 'max:255', new DireccionEntrega],
            'departamento' => ['bail', 'required_with:provincia,distrito,telefono,referencia', 'nullable', 'string', 'max:100', new UbicacionEntrega],
            'provincia' => ['bail', 'required_with:departamento,distrito,telefono,referencia', 'nullable', 'string', 'max:100', new UbicacionEntrega],
            'distrito' => ['bail', 'required_with:departamento,provincia,telefono,referencia', 'nullable', 'string', 'max:100', new UbicacionEntrega],
            'referencia' => ['nullable', 'string', 'max:500'],
            'medio_pago_id' => ['bail', Rule::requiredIf($medioManualDisponible), 'nullable', 'integer', 'min:1', $medioDisponible],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'checkout_token.*' => 'La solicitud de compra ha vencido; vuelve a revisar el carrito.',
            'nombre.required' => NombreCompleto::MENSAJE,
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido, como nombre@ejemplo.com.',
            'telefono.required' => 'Escribe el celular de contacto para la entrega.',
            'telefono.required_with' => 'Escribe el celular de contacto para la entrega.',
            'medio_pago_id.required' => 'Selecciona un medio de pago.',
            'medio_pago_id.exists' => 'El medio de pago seleccionado no está disponible.',
            'medio_pago_id.prohibited' => 'No hay medios de pago disponibles para esta compra.',
        ];
    }
}
