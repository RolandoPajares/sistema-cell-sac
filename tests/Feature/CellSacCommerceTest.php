<?php

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\Comercio\Cupon;
use App\Models\Comercio\Pedido;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('aplica encabezados HTTP defensivos sin alterar la respuesta de salud', function (): void {
    $this->get('/up')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

/**
 * Ejecuta la operación productForCellSac definida por la clase CellSacCommerceTest.
 *
 * @param  mixed  $attributes  Parámetro recibido por la operación.
 * @return Producto Resultado de la operación.
 */
function productForCellSac(array $attributes = []): Producto
{
    $scope = SpanishAccessFixture::organization();
    $stock = $attributes['existencias'] ?? 4;
    $category = Categoria::factory()->create(['empresa_id' => $scope['empresa_id']]);

    $product = Producto::factory()->create($attributes + [
        'categoria_id' => $category->id,
        'categoria' => $category->nombre,
        'nombre' => 'Galaxy test',
        'empresa_id' => $scope['empresa_id'],
    ]);

    DB::table('existencias_almacen')->insert([
        'almacen_id' => $scope['almacen_id'], 'sede_id' => $scope['sede_id'],
        'empresa_id' => $scope['empresa_id'], 'producto_id' => $product->id,
        'cantidad_fisica' => $stock, 'cantidad_reservada' => 0,
        'actualizado_en' => now(),
    ]);

    return $product;
}

it('registers public accounts only as retail customers', function () {
    SpanishAccessFixture::organization();
    $response = $this->post(route('register.store'), [
        'nombre' => 'Cliente Prueba',
        'correo' => 'cliente@example.test',
        'tipo_cliente' => 'minorista',
        'password' => 'PruebaSegura123',
        'password_confirmation' => 'PruebaSegura123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertDatabaseHas('usuarios', ['correo' => 'cliente@example.test', 'rol' => 'cliente_minorista']);
});

it('filters the active Eloquent catalog and hides inactive products', function () {
    $active = productForCellSac();
    productForCellSac(['nombre' => 'Producto oculto', 'activo' => false]);

    $this->get(route('catalog.index', ['q' => 'Galaxy', 'render' => 'html']))
        ->assertOk()
        ->assertSee('data-render-mode="hybrid"', false)
        ->assertSee('value="Galaxy"', false);

    $this->getJson(route('api.v1.catalog.index', ['q' => 'Galaxy']))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Galaxy test')
        ->assertJsonMissing(['name' => 'Producto oculto']);

    $this->get(route('catalog.show', $active))->assertOk()
        ->assertSee('data-render-mode="hybrid"', false)->assertSee('Galaxy test');
    $this->getJson(route('api.v1.catalog.show', $active))->assertOk()->assertJsonPath('data.name', 'Galaxy test');
    $this->get(route('catalog.show', ['product' => $active, 'render' => 'html']))
        ->assertOk()->assertSee('data-render-mode="hybrid"', false);
});

it('creates a pending order and decrements stock atomically at checkout', function () {
    $user = SpanishAccessFixture::user('cliente_minorista');
    $product = productForCellSac(['precio' => 500, 'existencias' => 4]);
    $checkoutToken = bin2hex(random_bytes(32));

    $this->actingAs($user)->post(route('cart.add', $product), ['cantidad' => 2])->assertRedirect();
    $this->actingAs($user)->withSession(['checkout_token' => $checkoutToken])
        ->post(route('checkout'), ['checkout_token' => $checkoutToken])->assertRedirect();

    $this->assertDatabaseHas('pedidos', ['usuario_id' => $user->id, 'total' => 1000]);
    expect((int) $product->fresh()->existencias)->toBe(2)
        ->and(Pedido::count())->toBe(1);
});

it('applies a valid coupon once and records the discounted total', function () {
    $user = SpanishAccessFixture::user('cliente_minorista');
    $alcance = SpanishAccessFixture::organization();
    $product = productForCellSac(['precio' => 100, 'existencias' => 3]);
    $checkoutToken = bin2hex(random_bytes(32));
    $coupon = Cupon::create([
        'empresa_id' => $alcance['empresa_id'],
        'codigo' => 'SALE10',
        'tipo_descuento' => 'porcentaje',
        'valor' => 10,
        'minimo_compra' => 0,
        'limite_usos' => 1,
        'usos' => 0,
        'inicia_en' => now()->subHour(),
        'finaliza_en' => now()->addDay(),
        'activo' => true,
    ]);

    $this->actingAs($user)->withSession(['cart' => [$product->id => 1], 'checkout_token' => $checkoutToken])
        ->from(route('cart.index'))
        ->post(route('cart.coupon'), ['codigo' => 'sale10'])
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('coupon_code', 'SALE10');

    $this->get(route('cart.index'))->assertOk()
        ->assertSee('data-cart-discount>- S/ 10.00', false)
        ->assertSee('data-cart-grand-total>S/ 90.00', false);
    $this->patchJson(route('cart.update', $product), ['cantidad' => 2])->assertOk()
        ->assertJson(['cart_total' => 200, 'cart_discount' => 20, 'cart_grand_total' => 180]);
    $this->patchJson(route('cart.update', $product), ['cantidad' => 1])->assertOk();
    $this->get(route('checkout.form'))->assertOk()
        ->assertSee('data-checkout-total>S/ 90.00', false);
    expect((int) $coupon->fresh()->usos)->toBe(0);

    $this->post(route('checkout'), ['checkout_token' => $checkoutToken])
        ->assertRedirect();

    $this->assertDatabaseHas('pedidos', ['subtotal' => 100, 'descuento' => 10, 'total' => 90, 'cupon_id' => $coupon->id]);
    expect((int) $coupon->fresh()->usos)->toBe(1);
});

it('rechaza un cupón por debajo del mínimo y permite retirarlo sin consumirlo', function (): void {
    $user = SpanishAccessFixture::user('cliente_minorista');
    $alcance = SpanishAccessFixture::organization();
    $product = productForCellSac(['precio' => 100, 'existencias' => 3]);
    $checkoutToken = bin2hex(random_bytes(32));
    $cupon = Cupon::create([
        'empresa_id' => $alcance['empresa_id'],
        'codigo' => 'MINIMO150',
        'tipo_descuento' => 'porcentaje',
        'valor' => 10,
        'minimo_compra' => 150,
        'usos' => 0,
        'inicia_en' => now()->subHour(),
        'finaliza_en' => now()->addDay(),
        'activo' => true,
    ]);

    $this->actingAs($user)->withSession(['cart' => [$product->id => 2], 'checkout_token' => $checkoutToken])
        ->from(route('cart.index'))
        ->post(route('cart.coupon'), ['codigo' => $cupon->codigo])
        ->assertSessionHas('coupon_code', $cupon->codigo);
    $this->patchJson(route('cart.update', $product), ['cantidad' => 1])->assertOk()
        ->assertJson(['cart_total' => 100, 'cart_discount' => 0, 'cart_grand_total' => 100, 'cart_coupon_error' => 'El pedido no alcanza el mínimo del cupón.']);
    $this->get(route('checkout.form'))->assertOk()->assertSee('Revisar el cupón en el carrito');
    $this->postJson(route('checkout'), ['checkout_token' => $checkoutToken])->assertUnprocessable()->assertJsonValidationErrors('codigo');
    expect(Pedido::count())->toBe(0)->and((int) $cupon->fresh()->usos)->toBe(0);

    $this->from(route('cart.index'))->post(route('cart.coupon'), ['accion' => 'quitar'])
        ->assertRedirect(route('cart.index'))->assertSessionMissing('coupon_code');
});

it('returns an error when a public coupon does not exist', function () {
    $user = SpanishAccessFixture::user('cliente_minorista');
    $product = productForCellSac(['precio' => 100, 'existencias' => 3]);

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1]])
        ->from(route('cart.index'))
        ->post(route('cart.coupon'), ['codigo' => 'NOEXISTE'])
        ->assertRedirect(route('cart.index'))
        ->assertSessionHasErrors('codigo');
});

it('forbids a customer from viewing another user order', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $product = productForCellSac();
    $order = Pedido::create(['usuario_id' => $owner->id, 'total' => 500, 'subtotal' => 500, 'descuento' => 0, 'estado' => 'Pendiente', 'creado_en' => now()]);
    $order->details()->create(['producto_id' => $product->id, 'cantidad' => 1, 'precio_unitario' => 500]);

    $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
});

it('blocks non-admin roles from product administration', function () {
    $user = User::factory()->create(['rol' => 'marketing']);

    $this->actingAs($user)->get(route('management.products'))->assertForbidden();
});

it('does not disclose private order summaries to public assistant visitors', function () {
    $user = User::factory()->create(['rol' => 'cliente_minorista']);
    Pedido::create([
        'usuario_id' => $user->id,
        'total' => 500,
        'subtotal' => 500,
        'descuento' => 0,
        'estado' => 'Pendiente',
        'creado_en' => now(),
    ]);

    $response = $this->postJson(route('assistant.ask'), ['consulta' => '¿Cuántos pedidos pendientes hay?']);

    $response
        ->assertOk()
        ->assertJsonPath('respuesta.mensaje', 'Inicia sesion para consultar tus pedidos.')
        ->assertJsonMissing(['mensaje' => 'Hay 1 pedido pendiente en tu alcance autorizado.']);
});

it('limits customer assistant order summaries to the authenticated customer', function () {
    $owner = SpanishAccessFixture::user('cliente_minorista');
    $other = SpanishAccessFixture::user('cliente_minorista');
    $scope = SpanishAccessFixture::organization();
    Pedido::create([
        'usuario_id' => $owner->id,
        'total' => 500,
        'subtotal' => 500,
        'descuento' => 0,
        'estado' => 'Pendiente',
        'creado_en' => now(),
        'empresa_id' => $scope['empresa_id'],
        'sede_id' => $scope['sede_id'],
        'almacen_id' => $scope['almacen_id'],
    ]);
    Pedido::create([
        'usuario_id' => $other->id,
        'total' => 700,
        'subtotal' => 700,
        'descuento' => 0,
        'estado' => 'Pendiente',
        'creado_en' => now(),
        'empresa_id' => $scope['empresa_id'],
        'sede_id' => $scope['sede_id'],
        'almacen_id' => $scope['almacen_id'],
    ]);

    $response = $this->actingAs($owner)->postJson(route('assistant.ask'), ['consulta' => 'pedidos pendientes']);

    $response
        ->assertOk()
        ->assertJsonPath('respuesta.mensaje', 'Hay 1 pedido pendiente en tu alcance autorizado.');
});

it('preserves the seven supported roles', function () {
    SpanishAccessFixture::organization();

    expect(User::availableRoleCodes())->toHaveCount(7);
    foreach (['administrador', 'compras_logistica', 'ventas_mayoristas', 'ventas_minoristas', 'marketing', 'cliente_mayorista', 'cliente_minorista'] as $role) {
        expect(User::availableRoleCodes())->toContain($role);
    }
});
