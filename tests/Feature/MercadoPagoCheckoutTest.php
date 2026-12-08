<?php

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\Comercio\Pedido;
use App\Servicios\Compartidos\Comercio\ServicioPedidos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\SpanishAccessFixture;

beforeEach(function (): void {
    config(['services.mercado_pago' => ['enabled' => true, 'access_token' => 'token-ficticio', 'webhook_secret' => 'firma-ficticia']]);
    Http::preventStrayRequests();

    Schema::create('intentos_pago', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('empresa_id');
        $table->unsignedInteger('pedido_id');
        $table->unsignedBigInteger('medio_pago_id');
        $table->unsignedBigInteger('pago_id')->unique();
        $table->string('proveedor', 100);
        $table->string('clave_idempotencia', 64);
        $table->string('referencia_externa', 160)->nullable();
        $table->string('estado', 30);
        $table->char('moneda', 3);
        $table->decimal('importe', 15, 2);
        $table->string('codigo_respuesta', 80)->nullable();
        $table->dateTime('solicitado_en')->useCurrent();
        $table->dateTime('respondido_en')->nullable();
        $table->unique(['empresa_id', 'clave_idempotencia']);
    });

    $ubicacion = SpanishAccessFixture::organization();
    $categoria = Categoria::factory()->create(['empresa_id' => $ubicacion['empresa_id']]);
    $this->producto = Producto::factory()->create([
        'empresa_id' => $ubicacion['empresa_id'], 'categoria_id' => $categoria->id, 'categoria' => $categoria->nombre,
        'precio' => 250, 'existencias' => 4, 'precio_oferta' => null,
    ]);
    DB::table('existencias_almacen')->insert([
        ...$ubicacion, 'producto_id' => $this->producto->id,
        'cantidad_fisica' => 4, 'cantidad_reservada' => 0, 'actualizado_en' => now(),
    ]);
    $this->medioMercado = DB::table('medios_pago')->insertGetId([
        'codigo' => 'mercado_pago', 'nombre' => 'Mercado Pago (prueba)', 'activo' => false,
    ]);
    $this->tokenCompra = str_repeat('c', 64);
    $this->idMercado = 'ORDTST01KS5AJ6HTK2HRQ3XJ3C2JCKP9';
    $this->urlMercado = 'https://www.mercadopago.com.pe/checkout/v1/redirect?order_id='.$this->idMercado;
});

/** @return array<string, mixed> */
function ordenFicticiaMercadoPago(string $id, string $clave, string $url, array $cambios = []): array
{
    return $cambios + [
        'id' => $id, 'external_reference' => $clave, 'currency' => 'PEN', 'total_amount' => '250.00',
        'total_paid_amount' => '0.00', 'status' => 'created', 'checkout_url' => $url,
    ];
}

it('abre Mercado Pago una sola vez al confirmar el pedido y conserva el enlace de pago', function (string $entorno, bool $pruebaRemota): void {
    $this->app->instance('env', $entorno);
    config(['services.mercado_pago.allow_hosted_test' => $pruebaRemota]);
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    Http::fake(fn (ClientRequest $peticion) => Http::response(
        ordenFicticiaMercadoPago($this->idMercado, $peticion->method() === 'POST'
            ? $peticion['external_reference'] : DB::table('intentos_pago')->value('clave_idempotencia'), $this->urlMercado),
        $peticion->method() === 'POST' ? 201 : 200,
    ));

    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra, '_token' => $this->tokenCompra])
        ->get(route('checkout.form'))->assertOk()
        ->assertSee('value="'.$this->medioMercado.'" selected>Mercado Pago</option>', false)
        ->assertDontSee('Mercado Pago (prueba)');
    $this->post(route('checkout'), ['_token' => $this->tokenCompra, 'checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertRedirect(route('checkout.mercado-pago.estado', Pedido::sole()));

    $pedido = Pedido::sole();
    $this->get(route('checkout.mercado-pago.estado', $pedido))
        ->assertOk()->assertHeader('Refresh', '0; url='.$this->urlMercado)
        ->assertSee('href="'.$this->urlMercado.'"', false);
    Http::assertSentCount(1);
    $this->get(route('checkout.mercado-pago.estado', [$pedido, 'collection_status' => 'approved']))
        ->assertOk()->assertHeaderMissing('Refresh')->assertSee('el pago sigue pendiente')
        ->assertSee('href="'.$this->urlMercado.'"', false);
    $this->actingAs(SpanishAccessFixture::user('cliente_minorista'))->get(route('checkout.mercado-pago.estado', $pedido))
        ->assertNotFound();
    $this->assertDatabaseCount('pagos', 1)->assertDatabaseCount('intentos_pago', 1);
    $this->assertDatabaseHas('pagos', ['pedido_id' => $pedido->id, 'estado' => 'pendiente', 'importe' => 250]);
    expect((int) $this->producto->fresh()->existencias)->toBe(3);
    Http::assertSent(fn (ClientRequest $peticion): bool => $peticion->method() === 'POST'
        && $peticion->url() === 'https://api.mercadopago.com/v1/orders'
        && $peticion['total_amount'] === '250.00'
        && $peticion['payer']['email'] === 'comprador@example.com'
        && $peticion->hasHeader('X-Idempotency-Key', $peticion['external_reference']));

    $this->actingAs(SpanishAccessFixture::user('administrador'))->get(route('management.orders'))
        ->assertOk()->assertViewHas('paidOrders', 0)
        ->assertViewHas('presentationOrders', fn (array $pedidos): bool => $pedidos[$pedido->id]['payment']['label'] === 'Pendiente de pago');
})->with([
    'entorno de pruebas' => ['testing', false],
    'despliegue con pruebas habilitadas' => ['production', true],
]);

it('oculta Mercado Pago en un despliegue sin la configuración de prueba completa', function (bool $pruebaRemota, bool $habilitado, string $token): void {
    $this->app->instance('env', 'production');
    config([
        'services.mercado_pago.allow_hosted_test' => $pruebaRemota,
        'services.mercado_pago.enabled' => $habilitado,
        'services.mercado_pago.access_token' => $token,
    ]);
    $cliente = SpanishAccessFixture::user('cliente_minorista');

    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra, '_token' => $this->tokenCompra])
        ->get(route('checkout.form'))->assertOk()->assertDontSee('>Mercado Pago</option>', false);
    $this->postJson(route('checkout'), ['_token' => $this->tokenCompra, 'checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertUnprocessable();

    $this->assertDatabaseCount('pedidos', 0)->assertDatabaseCount('intentos_pago', 0);
    Http::assertNothingSent();
})->with([
    'sin permiso de pruebas en servidor' => [false, true, 'token-ficticio'],
    'con la integración desactivada' => [true, false, 'token-ficticio'],
    'sin token' => [true, true, ''],
]);

it('descarta un enlace para una orden real cuando el servidor acepta únicamente pruebas', function (): void {
    $this->app->instance('env', 'production');
    config(['services.mercado_pago.allow_hosted_test' => true]);
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $ordenReal = 'ORD01JYH1Z1YJN4HZ8J3Q0RB3YP6D';
    $enlaceReal = 'https://www.mercadopago.com.pe/checkout/v1/redirect?order_id='.$ordenReal;
    Http::fake([
        'https://api.mercadopago.com/v1/orders' => fn (ClientRequest $peticion) => Http::response(
            ordenFicticiaMercadoPago($ordenReal, $peticion['external_reference'], $enlaceReal),
            201,
        ),
    ]);

    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra, '_token' => $this->tokenCompra])
        ->post(route('checkout'), ['_token' => $this->tokenCompra, 'checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertRedirect(route('checkout.mercado-pago.estado', Pedido::sole()));

    $this->get(route('checkout.mercado-pago.estado', Pedido::sole()))
        ->assertOk()->assertHeaderMissing('Refresh')->assertDontSee($enlaceReal);
    $this->assertDatabaseHas('intentos_pago', ['estado' => 'iniciado', 'referencia_externa' => null])
        ->assertDatabaseHas('pagos', ['estado' => 'pendiente']);
    Http::assertSentCount(1);
});

it('permite reintentar el pago de un invitado sin duplicar el pedido, el pago ni el descuento de stock', function (): void {
    Http::fake(function (ClientRequest $peticion) {
        if ($peticion->method() === 'GET') {
            return Http::response(ordenFicticiaMercadoPago(
                $this->idMercado, DB::table('intentos_pago')->value('clave_idempotencia'), $this->urlMercado,
            ));
        }

        return Http::recorded()->isEmpty()
            ? Http::response([], 503)
            : Http::response(ordenFicticiaMercadoPago($this->idMercado, $peticion['external_reference'], $this->urlMercado), 201);
    });

    $this->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->post(route('checkout'), [
            'checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado,
            'nombre' => 'Cliente de prueba', 'correo' => 'prueba@example.test', 'direccion' => 'Calle de prueba 123',
            'telefono' => '987654321', 'departamento' => 'Amazonas', 'provincia' => 'Bagua', 'distrito' => 'Bagua',
        ])->assertRedirect();

    $pedido = Pedido::sole();
    $this->get(route('checkout.mercado-pago.estado', $pedido))
        ->assertOk()->assertHeaderMissing('Refresh')->assertSee('Continuar en Mercado Pago');
    $this->post(route('checkout.mercado-pago.continuar', $pedido))->assertRedirect(route('checkout.mercado-pago.estado', $pedido));
    $this->assertDatabaseCount('pedidos', 1)->assertDatabaseCount('pagos', 1)->assertDatabaseCount('intentos_pago', 1);
    expect((int) $this->producto->fresh()->existencias)->toBe(3);
    $solicitudes = Http::recorded()->pluck(0);
    expect($solicitudes->count())->toBe(2)
        ->and($solicitudes[0]->header('X-Idempotency-Key'))->toBe($solicitudes[1]->header('X-Idempotency-Key'));
    $this->get(route('checkout.mercado-pago.estado', $pedido))
        ->assertOk()->assertHeader('Refresh', '0; url='.$this->urlMercado);

    $this->flushSession();
    $this->get(route('checkout.mercado-pago.estado', $pedido))->assertNotFound();
    $this->get(route('orders.tracking', [$pedido, 'token' => $this->tokenCompra]))
        ->assertOk()->assertSee('Consultar pago en Mercado Pago');
    $this->get(route('checkout.mercado-pago.estado', $pedido))
        ->assertOk()->assertSee('href="'.$this->urlMercado.'"', false);
});

it('abre el detalle de la compra acreditada y permite rastrearla por el número y el correo mostrados', function (): void {
    Schema::create('envios_pedidos', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('empresa_id');
        $table->unsignedBigInteger('sede_id');
        $table->unsignedBigInteger('almacen_id');
        $table->unsignedInteger('pedido_id');
        $table->string('codigo');
        $table->string('modalidad');
        $table->string('estado');
        $table->char('moneda', 3);
        $table->json('destino_historico');
        $table->unsignedBigInteger('creado_por_usuario_id')->nullable();
        $table->dateTime('creado_en');
        $table->string('transportista')->nullable();
        $table->string('numero_seguimiento')->nullable();
    });
    Schema::create('eventos_envios_pedidos', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('envio_pedido_id');
        $table->string('estado');
        $table->string('descripcion');
        $table->dateTime('ocurrido_en');
    });
    Http::fake(fn (ClientRequest $peticion) => Http::response(
        $peticion->method() === 'POST'
            ? ordenFicticiaMercadoPago($this->idMercado, $peticion['external_reference'], $this->urlMercado)
            : ordenFicticiaMercadoPago($this->idMercado, DB::table('intentos_pago')->value('clave_idempotencia'), $this->urlMercado,
                ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '250.00']),
    ));

    $correo = 'rastreo@example.test';
    $this->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->post(route('checkout'), [
            'checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado,
            'nombre' => 'Cliente de seguimiento', 'correo' => $correo, 'direccion' => 'Av. de prueba 123',
            'telefono' => '987654321', 'departamento' => 'Amazonas', 'provincia' => 'Bagua', 'distrito' => 'Bagua',
        ])->assertRedirect(route('checkout.mercado-pago.estado', Pedido::sole()));

    $pedido = Pedido::sole();
    $numero = 'CELL-'.str_pad((string) $pedido->id, 6, '0', STR_PAD_LEFT);
    $enlace = route('orders.tracking', [$pedido, 'token' => $this->tokenCompra]);
    $this->get(route('checkout.mercado-pago.estado', $pedido))->assertHeader('Refresh', '0; url='.$this->urlMercado);
    $this->get(route('checkout.mercado-pago.estado', [$pedido, 'status' => 'approved']))->assertOk()
        ->assertSee($enlace)->assertSee('Mercado Pago confirmó el pago.');

    $this->get($enlace)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertSee($numero)->assertSee($correo)->assertSee('Pago confirmado')
        ->assertSee('Av. de prueba 123')->assertSee($this->producto->nombre)->assertSee('Por asignar');

    $envio = $pedido->shipment;
    $envio->update(['transportista' => 'Transportista QA', 'numero_seguimiento' => 'GUIA-QA-16', 'estado' => 'despachado']);
    $envio->eventos()->create(['estado' => 'despachado', 'descripcion' => 'El envío salió del almacén', 'ocurrido_en' => now()]);
    $this->post(route('orders.tracking.search'), ['numero_pedido' => $numero, 'correo' => $correo])
        ->assertOk()->assertSee('Pago confirmado')->assertSee('GUIA-QA-16')->assertSee('La tienda despachó el pedido.')
        ->assertDontSee('El envío salió del almacén')
        ->assertDontSee('Av. de prueba 123');
    $this->post(route('orders.tracking.search'), ['numero_pedido' => $numero, 'correo' => 'otro@example.test'])
        ->assertRedirect(route('orders.tracking.index'))->assertSessionHasErrors('numero_pedido');
    $this->get(route('orders.tracking', [$pedido, 'token' => str_repeat('a', 64)]))->assertNotFound();
    $this->get(route('orders.pdf', [$pedido, 'token' => $this->tokenCompra]))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')->assertHeader('Referrer-Policy', 'no-referrer');
});

it('comprueba firma, importe y moneda y registra una sola vez una orden acreditada', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $importeConfirmado = '249.00';
    $monedaConfirmada = 'PEN';
    Http::fake(function (ClientRequest $peticion) use (&$importeConfirmado, &$monedaConfirmada) {
        if ($peticion->method() === 'POST') {
            return Http::response(ordenFicticiaMercadoPago($this->idMercado, $peticion['external_reference'], $this->urlMercado), 201);
        }

        return Http::response(ordenFicticiaMercadoPago(
            $this->idMercado, DB::table('intentos_pago')->value('clave_idempotencia'), $this->urlMercado,
            ['status' => 'processed', 'status_detail' => 'accredited', 'currency' => $monedaConfirmada, 'total_amount' => $importeConfirmado, 'total_paid_amount' => $importeConfirmado],
        ));
    });

    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->post(route('checkout'), ['checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertRedirect(route('checkout.mercado-pago.estado', Pedido::sole()));

    $webhook = route('api.mercado-pago.webhook', ['data.id' => $this->idMercado, 'type' => 'order']);
    $requestId = 'request-test-123';
    $timestamp = now()->timestamp;
    $firma = hash_hmac('sha256', 'id:'.strtolower($this->idMercado).';request-id:'.$requestId.';ts:'.$timestamp.';', 'firma-ficticia');
    $cabeceras = ['X-Request-Id' => $requestId, 'X-Signature' => "ts=$timestamp,v1=$firma"];

    $this->postJson($webhook, [], ['X-Request-Id' => $requestId, 'X-Signature' => "ts=$timestamp,v1=".str_repeat('0', 64)])
        ->assertUnauthorized();
    Http::assertSentCount(1);

    $this->postJson($webhook, [], $cabeceras)->assertServiceUnavailable();
    $this->assertDatabaseHas('pagos', ['estado' => 'pendiente']);
    $importeConfirmado = '250.00';
    $monedaConfirmada = 'USD';
    $this->postJson($webhook, [], $cabeceras)->assertServiceUnavailable();
    $this->assertDatabaseHas('pagos', ['estado' => 'pendiente']);
    $monedaConfirmada = 'PEN';

    $this->postJson($webhook, [], $cabeceras)->assertOk();
    $this->postJson($webhook, [], $cabeceras)->assertOk();
    Http::assertSentCount(4);
    $this->assertDatabaseCount('pagos', 1)->assertDatabaseHas('pagos', ['estado' => 'registrado', 'referencia' => $this->idMercado]);
    $this->assertDatabaseHas('intentos_pago', ['estado' => 'aprobado']);
    $this->get(route('checkout.mercado-pago.estado', Pedido::sole()))->assertOk()->assertSee('Mercado Pago confirmó el pago.');
    $this->get(route('orders.show', Pedido::sole()))->assertOk()->assertSee('Mercado Pago confirmó el pago.');

    $pedido = Pedido::sole();
    $this->actingAs(SpanishAccessFixture::user('administrador'))->get(route('management.orders'))
        ->assertOk()->assertViewHas('paidOrders', 1)
        ->assertViewHas('presentationOrders', fn (array $pedidos): bool => $pedidos[$pedido->id]['payment']['label'] === 'Pagado');
});

it('permite cancelar y recuperar existencias cuando Mercado Pago cerró el intento sin cobrar', function (): void {
    Http::fake(fn (ClientRequest $peticion) => Http::response(
        $peticion->method() === 'POST'
            ? ordenFicticiaMercadoPago($this->idMercado, $peticion['external_reference'], $this->urlMercado)
            : ordenFicticiaMercadoPago($this->idMercado, DB::table('intentos_pago')->value('clave_idempotencia'), $this->urlMercado, ['status' => 'canceled', 'total_paid_amount' => null]),
    ));
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->post(route('checkout'), ['checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertRedirect(route('checkout.mercado-pago.estado', Pedido::sole()));

    $pedido = Pedido::sole();
    $administrador = SpanishAccessFixture::user('administrador');
    expect(fn () => app(ServicioPedidos::class)->actualizarEstado($pedido, $administrador, 'Cancelado', null))
        ->toThrow(HttpException::class, 'requieren conciliación');
    $this->get(route('checkout.mercado-pago.estado', $pedido))->assertHeader('Refresh', '0; url='.$this->urlMercado);
    $this->get(route('checkout.mercado-pago.estado', $pedido))->assertOk()
        ->assertHeaderMissing('Refresh')
        ->assertSee('Mercado Pago cerró el intento sin confirmar el pago.')
        ->assertDontSee('Continuar en Mercado Pago');
    $this->assertDatabaseHas('pagos', ['estado' => 'rechazado']);
    app(ServicioPedidos::class)->actualizarEstado($pedido, $administrador, 'Cancelado', null);
    expect($pedido->fresh()->estado)->toBe('Cancelado')->and((int) $this->producto->fresh()->existencias)->toBe(4);
});

it('renueva un checkout de prueba sin duplicar el pedido, el stock ni los cobros pendientes', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $idNuevo = 'ORDTST01M999MMYVF2MNYGYC8FRNQD37';
    $urlNueva = 'https://www.mercadopago.com.pe/checkout/v1/redirect?order_id='.$idNuevo;
    $creaciones = 0;

    Http::fake(function (ClientRequest $peticion) use ($idNuevo, $urlNueva, &$creaciones) {
        if ($peticion->method() === 'POST' && str_ends_with($peticion->url(), '/orders')) {
            $nueva = ++$creaciones === 2;

            return Http::response(ordenFicticiaMercadoPago(
                $nueva ? $idNuevo : $this->idMercado,
                $peticion['external_reference'],
                $nueva ? $urlNueva : $this->urlMercado,
            ), 201);
        }

        $esNuevo = str_ends_with($peticion->url(), '/'.$idNuevo);
        $id = $esNuevo ? $idNuevo : $this->idMercado;
        $intento = DB::table('intentos_pago')->where('referencia_externa', $id)->first();
        $cambios = str_ends_with($peticion->url(), '/cancel') ? ['status' => 'canceled'] : [];

        return Http::response(ordenFicticiaMercadoPago(
            $id, $intento->clave_idempotencia, $esNuevo ? $urlNueva : $this->urlMercado, $cambios,
        ));
    });

    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->post(route('checkout'), ['checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertRedirect(route('checkout.mercado-pago.estado', Pedido::sole()));

    $pedido = Pedido::sole();
    $idAnterior = DB::table('intentos_pago')->value('id');
    $this->get(route('checkout.mercado-pago.estado', $pedido))->assertOk()
        ->assertSee('Generar otro enlace de pago');

    $this->post(route('checkout.mercado-pago.continuar', $pedido), ['renovar_intento' => $idAnterior])
        ->assertRedirect(route('checkout.mercado-pago.estado', $pedido));
    $this->get(route('checkout.mercado-pago.estado', $pedido))
        ->assertOk()->assertHeader('Refresh', '0; url='.$urlNueva)->assertSee('href="'.$urlNueva.'"', false)
        ->assertDontSee($this->urlMercado);
    $this->post(route('checkout.mercado-pago.continuar', $pedido), ['renovar_intento' => $idAnterior])
        ->assertRedirect(route('checkout.mercado-pago.estado', $pedido));

    $this->assertDatabaseCount('pedidos', 1)->assertDatabaseCount('intentos_pago', 2)->assertDatabaseCount('pagos', 2);
    $this->assertDatabaseHas('intentos_pago', ['id' => $idAnterior, 'estado' => 'rechazado']);
    $this->assertDatabaseHas('intentos_pago', ['referencia_externa' => $idNuevo, 'estado' => 'pendiente']);
    expect(DB::table('pagos')->where('pedido_id', $pedido->id)->where('estado', 'pendiente')->count())->toBe(1)
        ->and((int) $this->producto->fresh()->existencias)->toBe(3)
        ->and($creaciones)->toBe(2);
    Http::assertSent(fn (ClientRequest $peticion): bool => str_ends_with($peticion->url(), '/cancel')
        && $peticion->method() === 'POST' && $peticion->hasHeader('X-Idempotency-Key'));
});

it('confirma el pago que ya fue acreditado cuando se pide otro enlace', function (): void {
    Http::fake(function (ClientRequest $peticion) {
        if ($peticion->method() === 'POST') {
            return Http::response(ordenFicticiaMercadoPago($this->idMercado, $peticion['external_reference'], $this->urlMercado), 201);
        }

        return Http::response(ordenFicticiaMercadoPago(
            $this->idMercado, DB::table('intentos_pago')->value('clave_idempotencia'), $this->urlMercado,
            ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '250.00'],
        ));
    });

    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->post(route('checkout'), ['checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertRedirect(route('checkout.mercado-pago.estado', Pedido::sole()));

    $pedido = Pedido::sole();
    $idAnterior = DB::table('intentos_pago')->value('id');
    $this->post(route('checkout.mercado-pago.continuar', $pedido), ['renovar_intento' => $idAnterior])
        ->assertRedirect(route('checkout.mercado-pago.estado', $pedido));

    $this->assertDatabaseCount('intentos_pago', 1)->assertDatabaseCount('pagos', 1);
    $this->assertDatabaseHas('pagos', ['estado' => 'registrado']);
    Http::assertNotSent(fn (ClientRequest $peticion): bool => str_ends_with($peticion->url(), '/cancel'));
});

it('oculta Mercado Pago si el cupón cubre el total y evita crear un cobro de cero soles', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    DB::table('cupones')->insert([
        'empresa_id' => $this->producto->empresa_id,
        'codigo' => 'PRUEBATOTAL',
        'tipo_descuento' => 'porcentaje',
        'valor' => 100,
        'minimo_compra' => 0,
        'limite_usos' => 1,
        'usos' => 0,
        'activo' => true,
        'inicia_en' => now()->subHour(),
        'finaliza_en' => now()->addDay(),
    ]);

    $this->actingAs($cliente)->withSession([
        'cart' => [$this->producto->id => 1],
        'checkout_token' => $this->tokenCompra,
        'coupon_code' => 'PRUEBATOTAL',
    ])->get(route('checkout.form'))->assertOk()
        ->assertSee('El total es S/ 0.00.')
        ->assertDontSee('>Mercado Pago</option>', false);

    $this->postJson(route('checkout'), [
        'checkout_token' => $this->tokenCompra,
        'medio_pago_id' => $this->medioMercado,
    ])->assertUnprocessable()->assertJsonValidationErrors('medio_pago_id');

    $this->assertDatabaseCount('pedidos', 0)->assertDatabaseCount('intentos_pago', 0)->assertDatabaseCount('pagos', 0);
    $this->assertDatabaseHas('cupones', ['codigo' => 'PRUEBATOTAL', 'usos' => 0]);
    Http::assertNothingSent();
});

it('mantiene el pedido por coordinar si Mercado Pago es el único medio configurado', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->get(route('checkout.form'))->assertOk()->assertSee('Coordinar pago con la tienda');

    $this->post(route('checkout'), ['checkout_token' => $this->tokenCompra, 'medio_pago_id' => ''])
        ->assertRedirect(route('orders.show', Pedido::sole()));
    $this->assertDatabaseCount('pagos', 0)->assertDatabaseCount('intentos_pago', 0);
    Http::assertNothingSent();
});

it('conserva el checkout manual y rechaza el medio automático cuando la integración está apagada', function (): void {
    config(['services.mercado_pago.enabled' => false]);
    $medioManual = DB::table('medios_pago')->insertGetId(['codigo' => 'efectivo', 'nombre' => 'Efectivo', 'activo' => true]);
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $this->actingAs($cliente)->withSession(['cart' => [$this->producto->id => 1], 'checkout_token' => $this->tokenCompra])
        ->get(route('checkout.form'))->assertOk()->assertSee('Efectivo')
        ->assertDontSee('>Mercado Pago</option>', false);
    $this->postJson(route('checkout'), ['checkout_token' => $this->tokenCompra, 'medio_pago_id' => $this->medioMercado])
        ->assertUnprocessable()->assertJsonValidationErrors('medio_pago_id');
    $invalid = $this->from(route('checkout.form'))->post(route('checkout'), ['checkout_token' => $this->tokenCompra])
        ->assertRedirect(route('checkout.form'))->assertSessionHasErrors('medio_pago_id');
    $cookie = $invalid->getCookie(config('session.cookie'), decrypt: false);
    $vista = $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())->get(route('checkout.form'))->assertOk();
    preg_match('/data-checkout-initial-step="([^"]+)"/', $vista->getContent(), $paso);
    expect($paso[1] ?? null)->toBe('2');
    $vista->assertSee('aria-describedby="checkout-error-pago"', false);
    $this->assertDatabaseCount('pedidos', 0)->assertDatabaseCount('pagos', 0);

    $this->post(route('checkout'), ['checkout_token' => $this->tokenCompra, 'medio_pago_id' => $medioManual])
        ->assertRedirect(route('orders.show', Pedido::sole()));
    $this->assertDatabaseHas('pagos', ['estado' => 'pendiente', 'medio_pago_id' => $medioManual]);
    $this->assertDatabaseCount('intentos_pago', 0);
    Http::assertNothingSent();
});
