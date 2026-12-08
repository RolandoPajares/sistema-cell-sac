<?php

namespace App\Http\Controllers\Publico\Comercio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Publico\Comercio\FinalizarCompraRequest;
use App\Models\Catalogo\Producto;
use App\Models\Comercio\Pedido;
use App\Servicios\Compartidos\Comercio\ServicioPedidos;
use App\Servicios\Gestion\InventarioLogistica\ServicioInventario;
use App\Servicios\Publico\Comercio\ServicioCarrito;
use App\Servicios\Publico\Comercio\ServicioMercadoPago;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Define la responsabilidad de la clase FinalizarCompraController dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class FinalizarCompraController extends Controller
{
    /**
     * Inicializa la instancia con las dependencias y el estado requeridos.
     *
     * @return mixed Resultado de la operación.
     */
    public function __construct(
        private readonly ServicioPedidos $orderService,
        private readonly ServicioInventario $inventario,
        private readonly ServicioCarrito $carritoService,
        private readonly ServicioMercadoPago $mercadoPago,
    ) {}

    /**
     * Prepara la pantalla de checkout a partir del carrito normalizado de la sesión.
     *
     * Genera un token de checkout si falta, carga productos activos, calcula disponibilidad
     * y subtotales, y marca si todas las líneas pueden confirmarse sin modificar la base de datos.
     *
     * @param  Request  $request  Solicitud que contiene la sesión y el usuario comprador.
     * @return View Vista de checkout con líneas, total, token y condición de confirmación.
     */
    public function index(Request $request): View
    {
        // Comprueba la condicion ! is_string($request->session()->get('checkout_token')) antes de ejecutar este bloque.
        if (! is_string($request->session()->get('checkout_token'))) {
            $request->session()->put('checkout_token', bin2hex(random_bytes(32)));
        }
        // Guarda en $cart el resultado necesario para continuar esta operacion.
        $cart = $this->carritoService->normalizar((array) $request->session()->get('cart', []));
        // Prepara en $products la consulta que obtiene o modifica los registros necesarios.
        $products = Producto::query()->with('variants', 'category')->active()->whereIn('id', array_keys($cart))->get()->keyBy('id');
        // Guarda en $lines el resultado necesario para continuar esta operacion.
        $lines = collect($cart)->map(function (array $linea, int $id) use ($products): ?array {
            // Guarda en $product el resultado necesario para continuar esta operacion.
            $product = $products->get((int) $id);
            // Guarda en $disponible el resultado necesario para continuar esta operacion.
            $disponible = $product ? $this->inventario->disponibilidadPublica($product, $linea['variante_id']) : 0;

            // Comprueba la condicion ! $product || $linea['cantidad'] < 1 antes de ejecutar este bloque.
            if (! $product || $linea['cantidad'] < 1) {
                return null;
            }

            return [
                'product' => $product,
                'variant' => $linea['variante_id'] === null ? null : $product->variants->firstWhere('id', $linea['variante_id']),
                'quantity' => $linea['cantidad'],
                'disponible' => $disponible,
                'subtotal' => (float) $product->effective_price * $linea['cantidad'],
            ];
        })->filter()->values();
        $puedeConfirmar = $lines->isNotEmpty() && $lines->count() === count($cart)
            && $lines->every(fn (array $line): bool => $line['quantity'] <= $line['disponible']);

        $subtotal = $lines->sum('subtotal');
        $resumen = $this->orderService->resumenDescuento($request->session()->get('coupon_code'), $subtotal, $request->user());

        return view('publico.comercio.finalizar-compra', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            ...$resumen,
            'checkoutToken' => $request->session()->get('checkout_token'),
            'puedeConfirmar' => $puedeConfirmar,
            'direccionGuardada' => $request->user()?->direccionEntrega() ?? [],
            'paymentMethods' => Schema::hasTable('medios_pago') && Schema::hasTable('pagos')
                ? DB::table('medios_pago')->where(function ($query) use ($resumen): void {
                    $query->where('activo', true)->where('codigo', '!=', ServicioMercadoPago::CODIGO);
                    if ($resumen['total'] > 0 && $this->mercadoPago->disponible()) {
                        $query->orWhere('codigo', ServicioMercadoPago::CODIGO);
                    }
                })->orderBy('nombre')->get(['id', 'codigo', 'nombre'])
                : new Collection,
        ]);
    }

    /**
     * Convierte el carrito validado en un pedido mediante el servicio de pedidos.
     *
     * Rechaza un carrito vacío, delega la operación transaccional al servicio de checkout
     * con usuario, cupón, IP y token, y limpia las claves de sesión solo después de recibir
     * el pedido creado.
     *
     * @param  FinalizarCompraRequest  $request  Datos validados del checkout.
     * @return RedirectResponse Redirección al detalle del pedido registrado.
     *
     * @throws HttpException Si la sesión no contiene líneas de carrito.
     */
    public function store(FinalizarCompraRequest $request): RedirectResponse
    {
        // Guarda en $cart el resultado necesario para continuar esta operacion.
        $cart = (array) $request->session()->get('cart', []);
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_if($cart === [], 422, 'El carrito está vacío.');

        $medioPagoId = $request->validated('medio_pago_id');
        $esMercadoPago = $medioPagoId !== null
            && DB::table('medios_pago')->where('id', $medioPagoId)->value('codigo') === ServicioMercadoPago::CODIGO;
        abort_if($esMercadoPago && ! $this->mercadoPago->disponible(), 422, 'Mercado Pago no está disponible.');

        $order = DB::transaction(function () use ($request, $cart, $medioPagoId, $esMercadoPago): Pedido {
            $order = $request->user() !== null
                // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
                ? $this->orderService->finalizarCompra($request->user(), $cart, $request->session()->get('coupon_code'), $request->ip(), $request->validated('checkout_token'), $request->validated())
                // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
                : $this->orderService->finalizarCompraInvitado($cart, $request->session()->get('coupon_code'), $request->ip(), $request->validated());

            if ($esMercadoPago && (float) $order->total <= 0) {
                throw ValidationException::withMessages([
                    'medio_pago_id' => 'El total de este pedido es S/ 0.00. Continúa sin usar Mercado Pago.',
                ]);
            }

            $this->orderService->registrarPagoPendiente($order, $medioPagoId, $request->user()?->getKey(), $esMercadoPago);

            if ($esMercadoPago) {
                $this->mercadoPago->prepararIntento($order, (int) $medioPagoId);
            } elseif (Schema::hasTable('intentos_pago')) {
                abort_if($this->mercadoPago->intento($order) !== null, 409, 'El pedido ya inició su pago en Mercado Pago.');
            }

            return $order;
        }, 3);

        $request->session()->forget(['cart', 'coupon_code', 'checkout_token']);

        if ($esMercadoPago) {
            if ($request->user() === null) {
                $request->session()->put('mercado_pago_invitados.'.$order->id, $request->validated('checkout_token'));
            }

            $intento = $this->mercadoPago->intento($order);
            $url = $intento === null ? null : $this->mercadoPago->abrirCheckout($order, $intento);

            $respuesta = redirect()->route('checkout.mercado-pago.estado', $order);

            return $url !== null ? $respuesta->with('mercado_pago.abrir.'.$intento->id, $url) : $respuesta
                ->with('error', 'El pedido quedó registrado. Puedes volver a abrir Mercado Pago desde el estado del pago.');
        }

        // Comprueba la condicion $request->user() === null antes de ejecutar este bloque.
        if ($request->user() === null) {
            // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
            return redirect()->route('orders.tracking', [$order, 'token' => $request->validated('checkout_token')])
                ->with('status', 'Pedido registrado correctamente.');
        }

        // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
        return redirect()->route('orders.show', $order)->with('status', 'Pedido registrado. Puedes consultar el estado del pago en el detalle.');
    }
}
