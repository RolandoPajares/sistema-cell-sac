<?php

namespace App\Http\Controllers\Publico\Comercio;

use App\Http\Controllers\Controller;
use App\Models\Comercio\Pedido;
use App\Servicios\Publico\Comercio\ServicioMercadoPago;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SeguimientoPedidoController extends Controller
{
    /** Muestra el formulario público para localizar un pedido. */
    public function index(): View
    {
        return view('publico.comercio.seguimiento-publico', ['order' => null]);
    }

    /** Busca un pedido usando el número visible y el correo asociado a la compra. */
    public function search(Request $request): Response|RedirectResponse
    {
        $validated = $request->validate([
            'numero_pedido' => ['required', 'string', 'max:40'],
            'correo' => ['bail', 'required', 'string', 'max:160', 'email:filter'],
        ]);
        $orderNumber = trim($validated['numero_pedido']);
        $orderId = preg_match('/^(?:#\s*)?(?:CELL|PED)\s*-\s*(\d+)$/i', $orderNumber, $matches) === 1
            ? $matches[1]
            : (ctype_digit($orderNumber) ? $orderNumber : null);
        $order = Pedido::query()
            ->whereKey($orderId === null ? 0 : (int) $orderId)
            ->where(function ($query) use ($validated): void {
                $query->where('cliente_invitado_correo', $validated['correo'])
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('correo', $validated['correo']));
            })
            ->first();

        if (! $order) {
            return redirect()->route('orders.tracking.index')
                ->withInput()
                ->withErrors(['numero_pedido' => 'No encontramos un pedido con esos datos. Verifica el número y el correo.']);
        }

        $this->cargarDetalle($order);

        return response()->view('publico.comercio.seguimiento-publico', compact('order'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function show(Request $request, Pedido $order, ServicioMercadoPago $mercadoPago): Response
    {
        $token = $request->query('token');
        abort_unless($order->permiteSeguimientoInvitado($token), 404);
        $this->cargarDetalle($order);

        $intentoMercadoPago = $mercadoPago->disponible() ? $mercadoPago->intento($order) : null;
        if ($intentoMercadoPago !== null) {
            $request->session()->put('mercado_pago_invitados.'.$order->id, $token);
        }

        return response()->view('publico.comercio.seguimiento-invitado', compact('order', 'intentoMercadoPago', 'token'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function cargarDetalle(Pedido $order): void
    {
        $order->load('details.product', 'user');

        if (Schema::hasTable('pagos')) {
            $order->load('payments');
        }

        if (Schema::hasTable('envios_pedidos')) {
            $order->load(Schema::hasTable('eventos_envios_pedidos')
                ? ['shipment.eventos' => static fn ($eventos) => $eventos->latest('ocurrido_en')->latest('id')]
                : 'shipment');
        }
    }
}
