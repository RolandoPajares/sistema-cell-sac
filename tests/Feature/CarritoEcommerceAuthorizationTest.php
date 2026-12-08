<?php

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\Comercio\Pedido;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

/**
 * Crea un producto activo con saldo disponible en el almacén de pruebas.
 */
function productoParaCarritoEcommerce(array $attributes = []): Producto
{
    $scope = SpanishAccessFixture::organization();
    $category = Categoria::factory()->create(['empresa_id' => $scope['empresa_id']]);
    $product = Producto::factory()->create($attributes + [
        'categoria_id' => $category->id,
        'categoria' => $category->nombre,
        'empresa_id' => $scope['empresa_id'],
        'activo' => true,
    ]);

    DB::table('existencias_almacen')->insert([
        'almacen_id' => $scope['almacen_id'],
        'producto_id' => $product->id,
        'empresa_id' => $scope['empresa_id'],
        'sede_id' => $scope['sede_id'],
        'cantidad_fisica' => $attributes['existencias'] ?? 4,
        'cantidad_reservada' => 0,
        'actualizado_en' => now(),
    ]);

    return $product;
}

it('permite agregar productos a clientes mayoristas y minoristas', function (): void {
    foreach (['cliente_mayorista', 'cliente_minorista'] as $role) {
        $customer = SpanishAccessFixture::user($role);
        $product = productoParaCarritoEcommerce();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['cantidad' => 1])
            ->assertRedirect();

        expect(session('cart.'.$product->id.'.cantidad'))->toBe(1);
    }
});

it('abre mi cuenta desde la tienda y cuenta las unidades de un carrito con lineas actuales y heredadas', function (): void {
    $customer = SpanishAccessFixture::user('cliente_mayorista');
    $product = productoParaCarritoEcommerce();
    $legacyProduct = productoParaCarritoEcommerce();

    $this->actingAs($customer)
        ->post(route('cart.add', $product), ['cantidad' => 2])
        ->assertRedirect();
    $cart = session('cart') + [$legacyProduct->id => 3];

    $this->withSession(['cart' => $cart])->get(route('home'))
        ->assertOk()
        ->assertSee('class="header-account" href="'.route('dashboard').'"', false)
        ->assertSee('<sup>5</sup>', false);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('cartUnits', 5)
        ->assertSessionHas('cart', $cart);
});

it('mantiene el carrito aislado entre usuarios y permite modificarlo', function (): void {
    $owner = SpanishAccessFixture::user('cliente_minorista');
    $other = SpanishAccessFixture::user('cliente_minorista');
    $product = productoParaCarritoEcommerce();

    $this->actingAs($owner)
        ->post(route('cart.add', $product), ['cantidad' => 1])
        ->assertRedirect();
    $ownerCart = session('cart');

    $this->withSession(['cart' => []])->actingAs($other)
        ->get(route('cart.index'))
        ->assertOk()
        ->assertDontSee($product->nombre);

    $this->withSession(['cart' => $ownerCart])->actingAs($owner)
        ->patch(route('cart.update', $product), ['cantidad' => 2])
        ->assertRedirect();

    expect(session('cart.'.$product->id.'.cantidad'))->toBe(2);

    $this->post(route('cart.remove', $product))->assertRedirect();
    expect(session('cart'))->toBe([]);
});

it('permite carrito invitado y rechaza operadores sin permiso', function (): void {
    $product = productoParaCarritoEcommerce();

    $this->post(route('cart.add', $product), ['cantidad' => 1])->assertRedirect();

    $employee = SpanishAccessFixture::user('marketing');
    $this->actingAs($employee)
        ->postJson(route('cart.add', $product), ['cantidad' => 1])
        ->assertForbidden();
});

it('aplica las reglas vigentes al actualizar el carrito heredado', function (): void {
    $product = productoParaCarritoEcommerce();
    $inactivo = productoParaCarritoEcommerce(['activo' => false]);
    $employee = SpanishAccessFixture::user('marketing');
    $customer = SpanishAccessFixture::user('cliente_minorista');

    $this->actingAs($employee)
        ->postJson(route('legacy.cart.update'), ['cart' => [$product->id => 2]])
        ->assertForbidden();
    $this->actingAs($customer)
        ->postJson(route('legacy.cart.update'), ['cart' => 'invalido'])
        ->assertUnprocessable()->assertJsonValidationErrors('cart');
    $this->actingAs($customer)
        ->post(route('legacy.cart.update'), ['cart' => [$product->id => 25, $inactivo->id => 1]])
        ->assertRedirect()
        ->assertSessionHas('cart', [$product->id => ['cantidad' => 4, 'variante_id' => null]]);
});

it('agrega al carrito por json y devuelve el contador actualizado', function (): void {
    $product = productoParaCarritoEcommerce();

    $this->postJson(route('cart.add', $product), ['cantidad' => 1])
        ->assertCreated()
        ->assertJson([
            'message' => 'Producto agregado al carrito.',
            'cart_item_count' => 1,
        ]);

    expect(session('cart.'.$product->id.'.cantidad'))->toBe(1);
});

it('permite a un invitado modificar su carrito por json', function (): void {
    $product = productoParaCarritoEcommerce();

    $this->post(route('cart.add', $product), ['cantidad' => 1])->assertRedirect();

    $this->patchJson(route('cart.update', $product), ['cantidad' => 2])
        ->assertOk()
        ->assertJson(['quantity' => 2, 'cart_item_count' => 2]);

    expect(session('cart.'.$product->id.'.cantidad'))->toBe(2);
});

it('expone al invitado el shell asincrono del catalogo y el contrato de carrito', function (): void {
    $this->get(route('catalog.index', ['render' => 'html']))
        ->assertOk()
        ->assertSee('data-render-mode="hybrid"', false)
        ->assertSee('data-cart-url-template', false)
        ->assertSee('data-login-url', false)
        ->assertSee('catalog-product-template', false);
});

it('returns 422 for insufficient stock without writing the session', function (): void {
    $customer = SpanishAccessFixture::user('cliente_minorista');
    $product = productoParaCarritoEcommerce(['existencias' => 0]);

    $this->actingAs($customer)
        ->postJson(route('cart.add', $product), ['cantidad' => 1])
        ->assertStatus(422);

    expect(session('cart'))->toBeNull();
});

it('confirms an order for an authorized retail customer', function (): void {
    $customer = SpanishAccessFixture::user('cliente_minorista');
    $product = productoParaCarritoEcommerce();
    $token = bin2hex(random_bytes(32));

    $this->actingAs($customer)
        ->post(route('cart.add', $product), ['cantidad' => 1])
        ->assertRedirect();

    $this->withSession(['checkout_token' => $token])
        ->post(route('checkout'), ['checkout_token' => $token])
        ->assertRedirect();

    expect(Pedido::query()->where('usuario_id', $customer->id)->exists())->toBeTrue();
});

it('completes a guest checkout and exposes only tokenized tracking', function (): void {
    $product = productoParaCarritoEcommerce(['precio' => 120]);

    $this->post(route('cart.add', $product), ['cantidad' => 1])->assertRedirect();
    $token = bin2hex(random_bytes(32));
    $this->withSession(['checkout_token' => $token])->postJson(route('checkout'), [
        'checkout_token' => $token,
        'nombre' => 'Comprador Invitado',
        'correo' => 'invitado@example.test',
        'direccion' => 'abc',
        'departamento' => 'Amazonas',
    ])->assertUnprocessable()->assertJsonValidationErrors(['direccion', 'provincia', 'distrito', 'telefono']);
    $response = $this->withSession(['checkout_token' => $token])
        ->post(route('checkout'), [
            'checkout_token' => $token,
            'nombre' => 'María José Núñez',
            'correo' => 'invitado@example.test',
            'telefono' => '+51 987 654 321',
            'direccion' => 'Mz. A Lt. 3',
            'departamento' => 'Amazonas',
            'provincia' => 'Bagua',
            'distrito' => 'Bagua',
        ]);

    $response->assertRedirect();
    $order = Pedido::query()->whereNull('usuario_id')->latest('id')->firstOrFail();
    expect($order->direccion_entrega_snapshot['distrito'])->toBe('Bagua');
    expect($order->cliente_invitado_telefono)->toBe('+51 987 654 321');
    $this->get(route('orders.tracking', [$order, 'token' => $token]))->assertOk()->assertSee('María José Núñez');
    $this->get(route('orders.tracking', [$order, 'token' => str_repeat('a', 64)]))->assertNotFound();
});

it('rechaza datos inválidos de identificación y celular antes de crear un pedido invitado', function (string $nombre): void {
    $product = productoParaCarritoEcommerce();
    $token = bin2hex(random_bytes(32));

    $respuesta = $this->withSession(['cart' => [$product->id => 1], 'checkout_token' => $token])
        ->postJson(route('checkout'), [
            'checkout_token' => $token, 'nombre' => $nombre, 'correo' => 'cliente@ejemplo',
            'telefono' => '812345678', 'direccion' => 'Av. Principal 123',
            'departamento' => 'Amazonas', 'provincia' => 'Bagua', 'distrito' => 'Bagua',
        ]);

    $respuesta->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'correo', 'telefono']);
    $respuesta->assertJsonPath('errors.nombre.0', 'Escribe tu nombre y al menos un apellido. "Puedes usar letras, espacios, pero no guiones y apóstrofos".');
    $respuesta->assertJsonPath('errors.telefono.0', 'Escribe un celular peruano de 9 dígitos que empiece en 9.');
    $this->assertDatabaseEmpty('pedidos');
})->with(['solo números' => '3455', 'guion' => 'Ana Soto-Núñez', 'apóstrofo' => 'Ana D’Ávila', 'inicial' => 'Ana N', 'sin apellido' => 'Ana', 'símbolo' => 'Ana @Núñez']);

it('rechaza una dirección abreviada o numérica y ubicaciones inválidas sin crear un pedido', function (string $direccion): void {
    $product = productoParaCarritoEcommerce();
    $token = bin2hex(random_bytes(32));

    $respuesta = $this->withSession(['cart' => [$product->id => 1], 'checkout_token' => $token])
        ->postJson(route('checkout'), [
            'checkout_token' => $token, 'nombre' => 'María Núñez', 'correo' => 'cliente@example.test',
            'telefono' => '987654321', 'direccion' => $direccion,
            'departamento' => 'a', 'provincia' => 'Bagua 2', 'distrito' => '2',
        ]);

    $respuesta->assertUnprocessable()->assertJsonValidationErrors(['direccion', 'departamento', 'provincia', 'distrito']);
    $this->assertDatabaseEmpty('pedidos');
})->with(['abreviatura' => 'av', 'solo números' => '123456789']);

it('usa la dirección guardada en el registro y conserva el destino de un pedido anterior al editar el perfil', function (): void {
    $producto = productoParaCarritoEcommerce();
    $direccion = [
        'direccion' => 'Jr. Amazonas 325', 'departamento' => 'Amazonas', 'provincia' => 'Bagua',
        'distrito' => 'Bagua', 'telefono' => '987654321', 'referencia' => 'Segundo piso',
    ];

    $this->post(route('register.store'), [
        'tipo_cliente' => 'minorista', 'nombre' => 'María Núñez', 'correo' => 'direccion@example.test',
        'password' => 'ClavePrueba1234', 'password_confirmation' => 'ClavePrueba1234', 'direccion_entrega' => $direccion,
    ])->assertRedirect(route('dashboard'));
    $usuario = auth()->user();
    expect($usuario->direccionEntrega())->toBe($direccion);

    $this->post(route('cart.add', $producto), ['cantidad' => 1])->assertRedirect();
    $this->get(route('checkout.form'))->assertOk()->assertViewHas('direccionGuardada', $direccion)->assertSee('Jr. Amazonas 325');
    $this->post(route('checkout'), ['checkout_token' => session('checkout_token'), ...$direccion])->assertRedirect();
    $pedido = Pedido::sole();

    $nueva = array_replace($direccion, ['direccion' => 'Mz. A Lt. 3', 'referencia' => null]);
    $this->put(route('account.address.update'), ['direccion_entrega' => $nueva])
        ->assertRedirect(route('account.profile.show', ['seccion' => 'direccion']));
    $this->put(route('management.account.preferences.update'), ['idioma' => 'es', 'menu_compacto' => '1'])->assertRedirect();

    expect($usuario->fresh()->direccionEntrega()['direccion'])->toBe('Mz. A Lt. 3')
        ->and($pedido->fresh()->direccion_entrega_snapshot['direccion'])->toBe('Jr. Amazonas 325');

    $this->post(route('cart.add', $producto), ['cantidad' => 1])->assertRedirect();
    $this->get(route('checkout.form'))->assertOk()->assertSee('Mz. A Lt. 3');
});

it('rechaza una dirección incompleta al registrar una cuenta', function (): void {
    SpanishAccessFixture::organization();

    $this->postJson(route('register.store'), [
        'tipo_cliente' => 'minorista', 'nombre' => 'María Núñez', 'correo' => 'incompleta@example.test',
        'password' => 'ClavePrueba1234', 'password_confirmation' => 'ClavePrueba1234',
        'direccion_entrega' => ['direccion' => 'Av. Principal 125'],
    ])->assertUnprocessable()->assertJsonValidationErrors(['direccion_entrega.departamento', 'direccion_entrega.telefono']);

    $this->assertDatabaseMissing('usuarios', ['correo' => 'incompleta@example.test']);
});

it('vuelve al paso de identificación con los errores sin intentar mostrar arreglos como texto', function (): void {
    $product = productoParaCarritoEcommerce();
    $token = bin2hex(random_bytes(32));

    $respuesta = $this->withSession(['cart' => [$product->id => 1], 'checkout_token' => $token])
        ->from(route('checkout.form'))->followingRedirects()->post(route('checkout'), [
            'checkout_token' => $token, 'nombre' => ['María Pérez'], 'correo' => 'cliente@example.test', 'telefono' => '   ',
        ]);

    $respuesta->assertOk()->assertSee('data-checkout-initial-step="0"', false)
        ->assertSee('id="checkout-error-nombre"', false)
        ->assertSee('Escribe el celular de contacto para la entrega.')
        ->assertSee('value="cliente@example.test"', false);
    $this->assertDatabaseEmpty('pedidos');
});
