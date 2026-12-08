<?php

namespace App\Http\Controllers\Publico\Comercio;

use App\Http\Controllers\Controller;
use App\Models\Comercio\Pedido;
use App\Servicios\Publico\Comercio\ServicioMercadoPago;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MercadoPagoController extends Controller
{
    public function __construct(private readonly ServicioMercadoPago $mercadoPago) {}

    public function estado(Request $request, Pedido $order): Response
    {
        $enlacePedido = $this->enlacePedidoAutorizado($request, $order);
        $intento = $this->mercadoPago->intento($order);
        abort_if($intento === null, 404);

        $enlaceInicial = $request->session()->pull('mercado_pago.abrir.'.$intento->id);
        $puedeContinuar = $order->estado !== 'Cancelado' && $this->mercadoPago->puedeContinuar($intento);
        $abrirAutomaticamente = $puedeContinuar && is_string($enlaceInicial);
        $urlPago = $abrirAutomaticamente ? $enlaceInicial : null;

        if (! $abrirAutomaticamente) {
            if ($puedeContinuar && $intento->referencia_externa !== null) {
                $urlPago = $this->mercadoPago->abrirCheckout($order, $intento);
            } else {
                $this->mercadoPago->sincronizar($intento);
            }
        }
        $intentoActual = $this->mercadoPago->intento($order);
        $puedeContinuar = $order->estado !== 'Cancelado' && $this->mercadoPago->puedeContinuar($intentoActual);
        if (! $puedeContinuar || $intentoActual->id !== $intento->id) {
            $urlPago = null;
        }

        $respuesta = response()->view('publico.comercio.pago-mercado-pago', [
            'pedido' => $order,
            'estado' => $intentoActual->estado,
            'puedeContinuar' => $puedeContinuar,
            'urlPago' => $urlPago,
            'renovarIntento' => $this->mercadoPago->puedeRenovar($order, $intentoActual) ? $intentoActual->id : null,
            'enlacePedido' => $enlacePedido,
        ])->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');

        return $abrirAutomaticamente && $urlPago !== null
            ? $respuesta->header('Refresh', '0; url='.$urlPago)
            : $respuesta;
    }

    public function continuar(Request $request, Pedido $order): RedirectResponse
    {
        $this->enlacePedidoAutorizado($request, $order);
        $intento = $this->mercadoPago->intento($order);
        abort_if($intento === null, 404);

        if ($request->filled('renovar_intento')) {
            $numero = $request->validate(['renovar_intento' => ['required', 'integer', 'min:1']])['renovar_intento'];
            $intento = (int) $numero === (int) $intento->id
                ? $this->mercadoPago->renovar($order, $intento, $request->user()?->getKey())
                : null;
        }

        $url = $intento === null ? null : $this->mercadoPago->abrirCheckout($order, $intento);

        $respuesta = redirect()->route('checkout.mercado-pago.estado', $order);

        return $url !== null ? $respuesta->with('mercado_pago.abrir.'.$intento->id, $url) : $respuesta
            ->with('error', 'Por ahora no pudimos abrir Mercado Pago. Consulta el estado de tu pedido antes de volver a intentar.');
    }

    private function enlacePedidoAutorizado(Request $request, Pedido $pedido): string
    {
        abort_unless($this->mercadoPago->disponible(), 404);

        if ($pedido->usuario_id !== null) {
            abort_unless($request->user() !== null && (int) $request->user()->getKey() === (int) $pedido->usuario_id, 404);

            return route('orders.show', $pedido);
        }

        $token = $request->session()->get('mercado_pago_invitados.'.$pedido->id);
        abort_unless($pedido->permiteSeguimientoInvitado($token), 404);

        return route('orders.tracking', [$pedido, 'token' => $token]);
    }
}
