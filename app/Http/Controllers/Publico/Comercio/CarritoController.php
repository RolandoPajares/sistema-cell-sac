<?php

namespace App\Http\Controllers\Publico\Comercio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Publico\Comercio\ActualizarCarritoRequest;
use App\Http\Requests\Publico\Comercio\AgregarCarritoRequest;
use App\Http\Requests\Publico\Comercio\AplicarCuponRequest;
use App\Models\Catalogo\Producto;
use App\Servicios\Compartidos\Comercio\ServicioPedidos;
use App\Servicios\Gestion\InventarioLogistica\ServicioInventario;
use App\Servicios\Publico\Comercio\ServicioCarrito;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Define la responsabilidad de la clase CarritoController dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class CarritoController extends Controller
{
    /**
     * Inicializa la instancia con las dependencias y el estado requeridos.
     *
     * @return mixed Resultado de la operación.
     */
    public function __construct(
        private readonly ServicioInventario $inventario,
        private readonly ServicioPedidos $pedidos,
        private readonly ServicioCarrito $carritoService,
    ) {}

    /**
     * Construye la vista del carrito con productos activos, variantes, stock y subtotales.
     *
     * Normaliza primero el contenido de la sesión y consulta solo los productos presentes
     * en ella. Las líneas cuyo producto ya no está disponible se excluyen de la vista.
     *
     * @param  Request  $request  Solicitud cuyo usuario y sesión contienen el carrito.
     * @return View Vista pública del carrito con líneas y total calculado.
     */
    public function index(Request $request): View
    {
        // Guarda en $cart el resultado necesario para continuar esta operacion.
        $cart = $this->carritoService->normalizar((array) $request->session()->get('cart', []));
        // Prepara en $products la consulta que obtiene o modifica los registros necesarios.
        $products = Producto::query()->with('images', 'variants', 'category')->active()->whereIn('id', array_keys($cart))->get()->keyBy('id');
        // Guarda en $lines el resultado necesario para continuar esta operacion.
        $lines = collect($cart)->map(function (array $linea, int $id) use ($products): ?array {
            // Guarda en $product el resultado necesario para continuar esta operacion.
            $product = $products->get((int) $id);
            // Guarda en $varianteId el resultado necesario para continuar esta operacion.
            $varianteId = $linea['variante_id'];
            $variante = $varianteId === null ? null : $product?->variants->firstWhere('id', $varianteId);
            // Guarda en $disponible el resultado necesario para continuar esta operacion.
            $disponible = $product ? $this->inventario->disponibilidadPublica($product, $varianteId) : 0;

            return $product ? [
                'product' => $product,
                'variant' => $variante,
                'quantity' => $linea['cantidad'],
                'disponible' => $disponible,
                'subtotal' => (float) $product->effective_price * $linea['cantidad'],
            ] : null;
        })->filter()->values();

        $subtotal = $lines->sum('subtotal');

        return view('publico.comercio.carrito', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            ...$this->pedidos->resumenDescuento($request->session()->get('coupon_code'), $subtotal, $request->user()),
        ]);
    }

    /**
     * Valida disponibilidad y agrega un producto o variante a la sesión del carrito.
     *
     * Exige variante cuando el producto la ofrece, valida que pertenezca al producto,
     * compara la cantidad acumulada contra el inventario disponible y redirige al checkout
     * cuando se solicita la opción de compra inmediata.
     *
     * @param  AgregarCarritoRequest  $request  Datos validados de cantidad, variante y compra inmediata.
     * @param  Producto  $product  Producto activo que se agregar—.
     * @return RedirectResponse Redirección al checkout o a la página anterior con el estado de la operación.
     *
     * @throws HttpException Si el producto, variante o stock no es válido.
     */
    public function add(AgregarCarritoRequest $request, Producto $product): RedirectResponse|JsonResponse
    {
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_unless(Producto::query()->active()->whereKey($product->getKey())->exists(), 404);
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $quantity = (int) ($request->validated('cantidad') ?? 1);
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $variantId = $request->validated('variante_id');
        $variantId = $variantId === null ? null : (int) $variantId;
        // Guarda en $hasVariants el resultado necesario para continuar esta operacion.
        $hasVariants = $product->variants()->exists();
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_if($hasVariants && $variantId === null, 422, 'Selecciona una variante.');
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_if(! $hasVariants && $variantId !== null, 422, 'Esta combinación no está disponible.');
        // Comprueba la condicion $variantId !== null antes de ejecutar este bloque.
        if ($variantId !== null) {
            // Detiene la solicitud si se cumple la validacion de seguridad indicada.
            abort_unless($product->variants()->whereKey($variantId)->where('estado', 'activo')->exists(), 422, 'Esta combinación no está disponible.');
        }
        // Guarda en $disponible el resultado necesario para continuar esta operacion.
        $disponible = $this->inventario->disponibilidadPublica($product, $variantId);
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_if($disponible < $quantity, 422, 'La cantidad supera el stock disponible.');

        // Guarda en $cart el resultado necesario para continuar esta operacion.
        $cart = $this->carritoService->normalizar((array) $request->session()->get('cart', []));
        // Guarda en $existente el resultado necesario para continuar esta operacion.
        $existente = $cart[$product->id] ?? null;
        $nuevaCantidad = $existente !== null && $existente['variante_id'] === $variantId
            ? $existente['cantidad'] + $quantity
            : $quantity;
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_if($nuevaCantidad > min(ServicioCarrito::MAX_CANTIDAD, $disponible), 422, 'La cantidad supera el máximo permitido o el stock disponible.');
        $cart[$product->id] = ['cantidad' => $nuevaCantidad, 'variante_id' => $variantId];
        $request->session()->put('cart', $cart);

        // Comprueba la condicion $request->boolean('comprar_ahora') antes de ejecutar este bloque.
        if ($request->boolean('comprar_ahora')) {
            // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
            return redirect()->route('checkout.form');
        }

        if ($request->expectsJson()) {
            $product->loadMissing('category');
            $variant = $variantId === null
                ? null
                : $product->variants()->whereKey($variantId)->first();

            return response()->json([
                'message' => 'Producto agregado al carrito.',
                'cart_item_count' => collect($cart)->sum(
                    fn (mixed $line): int => is_array($line) ? (int) ($line['cantidad'] ?? 0) : (int) $line,
                ),
                ...$this->totales($request, $cart),
                'product' => [
                    'name' => $product->nombre,
                    'brand' => $product->marca,
                    'category' => $product->category?->nombre ?: $product->categoria,
                    'image' => $product->url_imagen_principal,
                    'variant' => $variant?->nombre_color,
                    'quantity' => $nuevaCantidad,
                    'unit_price' => (float) $product->effective_price,
                    'original_price' => $product->precio_original !== null ? (float) $product->precio_original : null,
                    'discount' => $product->descuento !== null ? (float) $product->descuento : null,
                    'available_stock' => $disponible,
                    'subtotal' => (float) $product->effective_price * $nuevaCantidad,
                ],
                'links' => [
                    'cart' => route('cart.index'),
                    'checkout' => route('checkout.form'),
                ],
            ], 201);
        }

        // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
        return back()->with('status', 'Producto agregado al carrito.');
    }

    /**
     * Cambia o elimina la cantidad de un producto que ya está en el carrito.
     *
     * La cantidad cero elimina la línea; una cantidad positiva exige que la línea exista
     * y no supere la disponibilidad calculada para su variante.
     *
     * @param  ActualizarCarritoRequest  $request  Cantidad validada por el formulario.
     * @param  Producto  $product  Producto cuya línea se actualiza.
     * @return RedirectResponse Redirección a la página anterior con la sesión actualizada.
     *
     * @throws HttpException Si la línea no existe o supera el stock.
     */
    public function update(ActualizarCarritoRequest $request, Producto $product): RedirectResponse|JsonResponse
    {
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $quantity = (int) $request->validated('cantidad');
        // Guarda en $cart el resultado necesario para continuar esta operacion.
        $cart = $this->carritoService->normalizar((array) $request->session()->get('cart', []));
        // Guarda en $linea el resultado necesario para continuar esta operacion.
        $linea = $cart[$product->id] ?? null;

        // Comprueba la condicion $quantity === 0 antes de ejecutar este bloque.
        if ($quantity === 0) {
            unset($cart[$product->id]);
        } else {
            // Detiene la solicitud si se cumple la validacion de seguridad indicada.
            abort_unless($linea !== null, 404);
            // Guarda en $disponible el resultado necesario para continuar esta operacion.
            $disponible = $this->inventario->disponibilidadPublica($product, $linea['variante_id']);
            // Detiene la solicitud si se cumple la validacion de seguridad indicada.
            abort_if($quantity > $disponible, 422, 'La cantidad supera el stock disponible.');
            $cart[$product->id]['cantidad'] = $quantity;
        }

        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {
            $line = $cart[$product->getKey()] ?? null;

            return response()->json([
                'message' => $quantity === 0 ? 'Producto retirado del carrito.' : 'Cantidad actualizada.',
                'removed' => $quantity === 0,
                'quantity' => $line['cantidad'] ?? 0,
                'subtotal' => $quantity === 0 ? 0 : (float) $product->effective_price * $quantity,
                'cart_item_count' => collect($cart)->sum(fn (array $item): int => $item['cantidad']),
                ...$this->totales($request, $cart),
            ]);
        }

        // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
        return back();
    }

    /**
     * Modifica el estado o elimina el registro según la operación solicitada.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @param  mixed  $product  Parámetro recibido por la operación.
     * @return RedirectResponse Resultado de la operación.
     */
    public function remove(Request $request, Producto $product): RedirectResponse|JsonResponse
    {
        // Guarda en $cart el resultado necesario para continuar esta operacion.
        $cart = $this->carritoService->normalizar((array) $request->session()->get('cart', []));
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {

            return response()->json([
                'message' => 'Producto retirado del carrito.',
                'removed' => true,
                'cart_item_count' => collect($cart)->sum(fn (mixed $line): int => is_array($line) ? (int) ($line['cantidad'] ?? 0) : (int) $line),
                ...$this->totales($request, $cart),
                'links' => ['cart' => route('cart.index'), 'checkout' => route('checkout.form')],
            ]);
        }

        // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
        return back()->with('status', 'Producto retirado del carrito.');
    }

    /**
     * Ejecuta la operación clear definida por la clase CarritoController.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @return RedirectResponse Resultado de la operación.
     */
    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget(['cart', 'coupon_code']);

        // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
        return back()->with('status', 'Carrito vaciado.');
    }

    /**
     * Actualiza la información existente con los datos recibidos.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @return RedirectResponse Resultado de la operación.
     */
    public function updateLegacy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cart' => ['sometimes', 'array', 'max:100'],
            'items' => ['sometimes', 'array', 'max:100'],
        ]);
        $cart = $this->carritoService->normalizar($validated['cart'] ?? $validated['items'] ?? []);
        $products = Producto::query()->active()->with('variants')->whereIn('id', array_keys($cart))->get()->keyBy('id');

        foreach ($cart as $id => $linea) {
            $product = $products->get($id);
            $varianteId = $linea['variante_id'];
            $variant = $varianteId === null ? null : $product?->variants->firstWhere('id', $varianteId);
            if ($product === null || ($varianteId === null ? $product->variants->isNotEmpty() : $variant?->estado !== 'activo')) {
                unset($cart[$id]);

                continue;
            }

            $disponible = $this->inventario->disponibilidadPublica($product, $varianteId);
            $cart[$id]['cantidad'] = min($linea['cantidad'], $disponible, ServicioCarrito::MAX_CANTIDAD);
        }

        $request->session()->put('cart', array_filter($cart, fn (array $linea): bool => $linea['cantidad'] > 0));

        return back()->with('status', 'Carrito actualizado.');
    }

    public function applyCoupon(AplicarCuponRequest $request): RedirectResponse
    {
        if ($request->validated('accion') === 'quitar') {
            $request->session()->forget('coupon_code');

            return back()->with('status', 'Cupón retirado.');
        }

        $cart = $this->carritoService->normalizar((array) $request->session()->get('cart', []));
        $code = mb_strtoupper($request->validated('codigo'));
        $totales = $this->totales($request, $cart, $code);

        if ($totales['cart_total'] <= 0 || $totales['cart_coupon_error'] !== null) {
            throw ValidationException::withMessages(['codigo' => $totales['cart_coupon_error'] ?? 'Agrega un producto al carrito para aplicar el cupón.']);
        }

        $request->session()->put('coupon_code', $code);

        return back()->with('status', 'Cupón aplicado.');
    }

    /** @param array<int, array{cantidad:int,variante_id:?int}> $cart */
    private function totales(Request $request, array $cart, ?string $codigo = null): array
    {
        $subtotal = Producto::query()->active()->whereIn('id', array_keys($cart))->get()
            ->sum(fn (Producto $product): float => (float) $product->effective_price * $cart[$product->getKey()]['cantidad']);
        $resumen = $this->pedidos->resumenDescuento($codigo ?? $request->session()->get('coupon_code'), $subtotal, $request->user());

        return [
            'cart_total' => $subtotal,
            'cart_discount' => $resumen['descuento'],
            'cart_grand_total' => $resumen['total'],
            'cart_coupon_error' => $resumen['errorCupon'],
        ];
    }
}
