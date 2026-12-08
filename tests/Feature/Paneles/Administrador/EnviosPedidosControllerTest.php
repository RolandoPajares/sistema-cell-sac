<?php

use App\Models\Comercio\EnvioPedido;
use App\Models\Comercio\Pedido;
use App\Servicios\Compartidos\Comercio\ServicioPedidos;
use App\Servicios\Gestion\InventarioLogistica\EnviosEntregas\ServicioEnviosPedidos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\SpanishAccessFixture;

/**
 * Ejecuta la operación prepararEsquemaEnviosParaPrueba definida por la clase EnviosPedidosControllerTest.
 *
 * @return void Resultado de la operación.
 */
function prepararEsquemaEnviosParaPrueba(): void
{
    if (! Schema::hasTable('envios_pedidos')) {
        Schema::create('envios_pedidos', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id');
            $tabla->unsignedBigInteger('empresa_id');
            $tabla->unsignedBigInteger('sede_id');
            $tabla->unsignedInteger('pedido_id');
            $tabla->unsignedBigInteger('almacen_id');
            $tabla->unsignedBigInteger('guia_remision_id')->nullable();
            $tabla->string('codigo', 60);
            $tabla->string('modalidad', 30);
            $tabla->string('transportista', 120)->nullable();
            $tabla->string('servicio', 120)->nullable();
            $tabla->string('numero_seguimiento', 160)->nullable();
            $tabla->string('estado', 30)->default('pendiente');
            $tabla->char('moneda', 3)->default('PEN');
            $tabla->decimal('costo_envio', 15, 2)->default(0);
            $tabla->text('destino_historico');
            $tabla->dateTime('estimado_entrega_en', 6)->nullable();
            $tabla->dateTime('despachado_en', 6)->nullable();
            $tabla->dateTime('entregado_en', 6)->nullable();
            $tabla->unsignedBigInteger('creado_por_usuario_id')->nullable();
            $tabla->dateTime('creado_en', 6)->useCurrent();
        });
    }

    if (! Schema::hasTable('eventos_envios_pedidos')) {
        Schema::create('eventos_envios_pedidos', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id');
            $tabla->unsignedBigInteger('envio_pedido_id');
            $tabla->string('estado', 30);
            $tabla->string('descripcion', 500)->nullable();
            $tabla->string('fuente', 30)->default('interno');
            $tabla->string('identificador_externo', 160)->nullable();
            $tabla->dateTime('ocurrido_en', 6);
            $tabla->dateTime('registrado_en', 6)->useCurrent();
            $tabla->text('datos_seguros')->nullable();
        });
    }
}

/** @param array<string, int> $organizacion */
function crearEnvioParaPrueba(array $organizacion, string $codigo, string $estado = 'pendiente', ?string $seguimiento = null, int $pedidoId = 9001): int
{
    return (int) DB::table('envios_pedidos')->insertGetId([
        'empresa_id' => $organizacion['empresa_id'],
        'sede_id' => $organizacion['sede_id'],
        'pedido_id' => $pedidoId,
        'almacen_id' => $organizacion['almacen_id'],
        'codigo' => $codigo,
        'modalidad' => 'modalidad_de_prueba',
        'transportista' => 'transportista_de_prueba',
        'servicio' => 'servicio_de_prueba',
        'numero_seguimiento' => $seguimiento,
        'estado' => $estado,
        'moneda' => 'PEN',
        'costo_envio' => 0,
        'destino_historico' => json_encode(['referencia' => 'destino aislado de prueba'], JSON_THROW_ON_ERROR),
        'creado_en' => now(),
    ]);
}

it('guarda el transportista y la guía desde pedidos online y los muestra en el rastreo', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    $pedido = Pedido::query()->create([
        ...$organizacion,
        'canal' => 'ecommerce',
        'cliente_invitado_correo' => 'envio@example.test',
        'estado' => 'Entregado',
        'total' => 134.10,
    ]);
    $envio = crearEnvioParaPrueba($organizacion, 'ENV-FORMULARIO', 'pendiente', pedidoId: $pedido->id);
    $editar = route('management.orders.shipment.edit', $envio);
    $guardar = route('management.orders.shipment.update', $envio);
    $this->actingAs($administrador)->get(route('management.orders'))->assertOk()->assertSee($editar);
    $this->get($editar)->assertOk()->assertSee($pedido->numeroPublico())->assertSee('Guardar datos de envío');

    $datos = ['transportista' => 'Operador QA', 'numero_seguimiento' => 'GUÍA-QA-001/26',
        'servicio' => 'Entrega a domicilio', 'estimado_entrega_en' => '2030-06-20'];
    $this->patch($guardar, $datos + ['estado' => 'cancelado'])->assertRedirect($editar)->assertSessionHasNoErrors();
    $this->patch($guardar, $datos)->assertRedirect($editar);
    $envioActual = EnvioPedido::query()->findOrFail($envio);
    expect($envioActual->only(['transportista', 'numero_seguimiento', 'servicio']))->toBe(Arr::except($datos, 'estimado_entrega_en'))
        ->and($envioActual->estimado_entrega_en->toDateString())->toBe('2030-06-20')
        ->and($envioActual->estado)->toBe('pendiente')
        ->and($pedido->fresh()->estado)->toBe('Entregado');
    $this->assertDatabaseCount('eventos_envios_pedidos', 1);
    $this->assertDatabaseHas('registros_auditoria', ['accion' => 'shipment.details_updated', 'entidad_id' => $envio]);
    $this->get(route('management.orders.shipment.edit', $envio))->assertOk()
        ->assertSee('Entrega histórica')->assertSee('La fecha de entrega no está disponible.');
    $this->post(route('orders.tracking.search'), ['numero_pedido' => $pedido->numeroPublico(), 'correo' => 'envio@example.test'])
        ->assertOk()->assertSee('Operador QA')->assertSee('GUÍA-QA-001/26')
        ->assertSee('Entrega a domicilio')->assertSee('20/06/2030')->assertSee('Entregado');
});

it('valida la edición de la guía y respeta el acceso al envío por sede', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $admin = SpanishAccessFixture::user('administrador');
    SpanishAccessFixture::grantScreenReadPermission($admin, 'admin.shipments', 'management.inventory.preview.shipments');
    $envio = crearEnvioParaPrueba($organizacion, 'ENV-DATOS-VALIDACION');
    $detalle = route('management.inventory.preview.shipments.show', $envio);
    $guardar = route('management.inventory.shipments.details.adjust', $envio);
    $this->actingAs($admin)->get($detalle)->assertOk()->assertSee('Guardar datos de envío');
    $this->from($detalle)->patch($guardar, ['transportista' => '', 'numero_seguimiento' => str_repeat('X', 161)])
        ->assertRedirect($detalle)->assertSessionHasErrors(['transportista', 'numero_seguimiento']);
    $this->assertDatabaseCount('eventos_envios_pedidos', 0);
    $this->patch($guardar, ['transportista' => 'Reparto propio'])
        ->assertRedirect($detalle)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('envios_pedidos', ['id' => $envio, 'transportista' => 'Reparto propio', 'numero_seguimiento' => null]);

    $this->withSession(['sede_actual_id' => $organizacion['sede_id'] + 100])
        ->patch($guardar, ['transportista' => 'Otra sede'])->assertForbidden();
    $this->actingAs(SpanishAccessFixture::user('cliente_minorista'))
        ->patch(route('management.orders.shipment.update', $envio), ['transportista' => 'Cliente no autorizado'])
        ->assertForbidden();
    $this->assertDatabaseHas('envios_pedidos', ['id' => $envio, 'transportista' => 'Reparto propio']);
});

it('detiene los despachos sin destino confirmado y exige constancia para cerrar la entrega', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $admin = SpanishAccessFixture::user('administrador');
    $correo = 'destino@example.test';
    $pedido = Pedido::query()->create([
        ...$organizacion, 'canal' => 'ecommerce', 'estado' => 'Pendiente', 'total' => 50,
        'cliente_invitado_correo' => $correo, 'direccion_entrega_snapshot' => ['direccion' => 'Dirección antigua'],
    ]);
    $envio = crearEnvioParaPrueba($organizacion, 'ENV-VALIDAR-DESTINO', pedidoId: $pedido->id);
    $detalle = route('management.orders.shipment.edit', $envio);
    $revision = route('management.orders.shipment.address.update', $envio);
    $movimiento = route('management.orders.shipment.status.update', $envio);
    $rastreo = ['numero_pedido' => $pedido->numeroPublico(), 'correo' => $correo];

    $this->actingAs($admin)->from($detalle)->get($detalle)
        ->assertOk()->assertSee('Confirmar dirección');
    $this->patchJson(route('management.orders.status', $pedido), ['estado' => 'Entregado'])->assertUnprocessable();
    $this->patchJson($movimiento, ['estado' => 'despachado'])->assertUnprocessable()->assertJsonValidationErrors('estado');
    $this->patch($revision, ['revision_direccion' => 'por_corregir', 'direccion' => 'abc'])->assertRedirect()->assertSessionHasNoErrors();
    $this->get(route('management.orders'))->assertOk()->assertSee('Dirección por corregir');
    $this->post(route('orders.tracking.search'), $rastreo)->assertOk()->assertSee('Dirección pendiente de confirmar');
    $this->patchJson($revision, ['revision_direccion' => 'confirmada'])->assertUnprocessable()->assertJsonValidationErrors(['direccion', 'distrito', 'telefono']);
    $this->patchJson($revision, [
        'revision_direccion' => 'confirmada', 'direccion' => '12345678',
        'departamento' => 'a', 'provincia' => 'Bagua 2', 'distrito' => '2', 'telefono' => '987654321',
    ])->assertUnprocessable()->assertJsonValidationErrors(['direccion', 'departamento', 'provincia', 'distrito']);
    $this->patch($revision, [
        'revision_direccion' => 'confirmada', 'direccion' => 'Av. Corregida 135',
        'departamento' => 'Amazonas', 'provincia' => 'Bagua', 'distrito' => 'Bagua', 'telefono' => '987654321',
    ])->assertRedirect();
    $this->patchJson($movimiento, ['estado' => 'despachado'])->assertUnprocessable()->assertJsonValidationErrors('estado');
    $this->patch(route('management.orders.shipment.update', $envio), [
        'transportista' => 'Reparto local', 'numero_seguimiento' => 'GUIA-QA-135',
    ])->assertRedirect();
    $this->patch($movimiento, ['estado' => 'despachado'])->assertRedirect();
    expect($pedido->fresh()->estado)->toBe('Enviado');
    $this->get(route('management.orders'))->assertOk()->assertSee('Despachado');
    $this->patchJson(route('management.orders.shipment.update', $envio), [
        'transportista' => 'Reparto local', 'numero_seguimiento' => null,
    ])->assertUnprocessable()->assertJsonValidationErrors('numero_seguimiento');
    $this->patchJson($revision, ['revision_direccion' => 'por_corregir'])->assertUnprocessable()->assertJsonValidationErrors('direccion');
    $this->patchJson($movimiento, ['estado' => 'incidencia'])->assertUnprocessable()->assertJsonValidationErrors('descripcion');
    $this->patch($movimiento, ['estado' => 'incidencia', 'descripcion' => 'El transportista reprogramó la visita.'])->assertRedirect();
    $this->get(route('management.orders'))->assertOk()->assertSee('Incidencia de envío');
    $this->get($detalle)->assertOk()->assertSee('El transportista reprogramó la visita.');
    $this->post(route('orders.tracking.search'), $rastreo)->assertOk()
        ->assertSee('La tienda está revisando una incidencia con el envío.')
        ->assertDontSee('El transportista reprogramó la visita.');
    $this->patch($movimiento, ['estado' => 'en_transito'])->assertRedirect();
    $this->get(route('management.orders'))->assertOk()->assertSee('En tránsito');
    $this->patchJson($movimiento, ['estado' => 'entregado'])->assertUnprocessable()->assertJsonValidationErrors('constancia_entrega');
    $this->patch($movimiento, ['estado' => 'entregado', 'constancia_entrega' => 'POD-QA-135'])->assertRedirect();
    expect($pedido->fresh()->estado)->toBe('Entregado')
        ->and($pedido->fresh()->direccion_entrega_snapshot['direccion'])->toBe('Dirección antigua');
    $this->get($detalle)->assertOk()->assertSee('Av. Corregida 135')->assertSee('POD-QA-135');
    $this->post(route('orders.tracking.search'), $rastreo)->assertOk()->assertSee('Entrega confirmada por la tienda.')
        ->assertDontSee('POD-QA-135')->assertDontSee('Av. Corregida 135')->assertDontSee('987654321');
});

it('espera a que se acredite Mercado Pago antes del primer despacho', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $admin = SpanishAccessFixture::user('administrador');
    $pedido = Pedido::query()->create([...$organizacion, 'canal' => 'ecommerce', 'estado' => 'Pendiente', 'total' => 50]);
    $envio = crearEnvioParaPrueba($organizacion, 'ENV-MP-001', seguimiento: 'GUIA-QA-001', pedidoId: $pedido->id);
    EnvioPedido::findOrFail($envio)->update(['destino_historico' => ['revision_direccion' => 'confirmada']]);
    $medioPago = DB::table('medios_pago')->insertGetId(['codigo' => 'mercado_pago', 'nombre' => 'Mercado Pago', 'activo' => true]);
    app(ServicioPedidos::class)->registrarPagoPendiente($pedido, $medioPago, $admin->id, true);
    $ruta = route('management.orders.shipment.status.update', $envio);

    $this->actingAs($admin)->patchJson($ruta, ['estado' => 'despachado'])
        ->assertUnprocessable()->assertJsonValidationErrors('estado')
        ->assertJsonPath('errors.estado.0', 'Espera la confirmación del pago en línea antes de despachar el pedido.');
    $this->assertDatabaseHas('envios_pedidos', ['id' => $envio, 'estado' => 'pendiente', 'despachado_en' => null]);
    $this->assertDatabaseCount('eventos_envios_pedidos', 0);

    DB::table('pagos')->where('pedido_id', $pedido->id)->update(['estado' => 'registrado']);
    $this->patch($ruta, ['estado' => 'despachado'])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('envios_pedidos', ['id' => $envio, 'estado' => 'despachado']);
    $this->assertDatabaseHas('pedidos', ['id' => $pedido->id, 'estado' => 'Enviado']);
});

it('rechaza fechas de movimiento futuras y anteriores a la creación del envío', function (): void {
    $this->freezeTime();
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $admin = SpanishAccessFixture::user('administrador');
    $envio = crearEnvioParaPrueba($organizacion, 'ENV-FECHAS');
    $ruta = route('management.orders.shipment.status.update', $envio);

    foreach ([now()->subDay(), now()->addDay()] as $fecha) {
        $this->actingAs($admin)->patchJson($ruta, ['estado' => 'preparando', 'ocurrido_en' => $fecha->toDateTimeString()])
            ->assertUnprocessable()->assertJsonValidationErrors('ocurrido_en');
    }

    $this->assertDatabaseHas('envios_pedidos', ['id' => $envio, 'estado' => 'pendiente']);
    $this->assertDatabaseCount('eventos_envios_pedidos', 0);
});

it('muestra cero y un estado vacío cuando no hay envíos para la sede', function (): void {
    prepararEsquemaEnviosParaPrueba();
    SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    SpanishAccessFixture::grantScreenReadPermission($administrador, 'admin.shipments', 'management.inventory.preview.shipments');

    $respuesta = $this->withoutVite()->actingAs($administrador)->get(route('management.inventory.preview.shipments', [
        'estado' => 'en_transito', 'modalidad' => 'domicilio',
    ]));

    $respuesta->assertOk()
        ->assertViewHas('resumen', fn (array $resumen): bool => $resumen['total'] === 0 && $resumen['con_seguimiento'] === 0)
        ->assertSee('No hay envíos registrados para las sedes autorizadas.')
        ->assertDontSee('Olva Courier')
        ->assertDontSee('ENV-008726');
});

it('filtra envíos reales por texto estado y modalidad', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    SpanishAccessFixture::grantScreenReadPermission($administrador, 'admin.shipments', 'management.inventory.preview.shipments');
    $envioId = crearEnvioParaPrueba($organizacion, 'ENV-REAL-001', 'despachado', 'SEGUIMIENTO-REAL-001');
    DB::table('eventos_envios_pedidos')->insert([
        'envio_pedido_id' => $envioId,
        'estado' => 'despachado',
        'descripcion' => 'Evento de prueba anterior',
        'fuente' => 'interno',
        'ocurrido_en' => now()->subMinute(),
        'registrado_en' => now()->subMinute(),
    ]);
    DB::table('eventos_envios_pedidos')->insert([
        'envio_pedido_id' => $envioId,
        'estado' => 'actualizado',
        'descripcion' => 'Evento vigente de prueba',
        'fuente' => 'interno',
        'ocurrido_en' => now(),
        'registrado_en' => now(),
    ]);
    crearEnvioParaPrueba($organizacion, 'ENV-REAL-002', 'pendiente');

    $respuesta = $this->withoutVite()->actingAs($administrador)->get(route('management.inventory.preview.shipments', [
        'buscar' => 'SEGUIMIENTO-REAL-001',
        'estado' => 'despachado',
        'modalidad' => 'modalidad_de_prueba',
    ]));

    $respuesta->assertOk()
        ->assertViewHas('resumen', fn (array $resumen): bool => $resumen['total'] === 2 && $resumen['con_seguimiento'] === 1)
        ->assertViewHas('envios', fn ($envios): bool => $envios->total() === 1)
        ->assertSee('ENV-REAL-001')
        ->assertSee('SEGUIMIENTO-REAL-001')
        ->assertSee('Evento vigente de prueba')
        ->assertDontSee('Evento de prueba anterior')
        ->assertDontSee('ENV-REAL-002');
});

it('permite a logística operar envíos de su sede y deniega otras sedes, precios, pagos y permisos', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    $operador = SpanishAccessFixture::user('compras_logistica');
    SpanishAccessFixture::grantScreenReadPermission($administrador, 'admin.shipments', 'management.inventory.preview.shipments');
    DB::table('roles_permisos')->insert([
        'rol_id' => DB::table('roles')->where('codigo', 'compras_logistica')->value('id'),
        'permiso_id' => DB::table('permisos')->where('codigo', 'pantalla.admin.shipments.consultar')->value('id'),
        'alcance' => 'sede',
        'creado_en' => now(),
    ]);
    $envioPropio = crearEnvioParaPrueba($organizacion, 'ENV-SEDE-PRINCIPAL');

    $sedeAlternaId = DB::table('sedes')->insertGetId([
        'empresa_id' => $organizacion['empresa_id'],
        'codigo' => 'ENV-ALTERNATIVA',
        'nombre' => 'Sede alternativa de prueba',
        'activa' => true,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);
    $almacenAlternoId = DB::table('almacenes')->insertGetId([
        'sede_id' => $sedeAlternaId,
        'codigo' => 'ENV-ALTERNATIVO',
        'nombre' => 'Almacén alternativo de prueba',
        'tipo' => 'general',
        'permite_venta' => true,
        'activo' => true,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);
    $envioAjeno = crearEnvioParaPrueba([
        ...$organizacion,
        'sede_id' => $sedeAlternaId,
        'almacen_id' => $almacenAlternoId,
    ], 'ENV-SEDE-ALTERNATIVA');

    $respuesta = $this->withoutVite()
        ->actingAs($operador)
        ->withSession(['sede_actual_id' => $organizacion['sede_id']])
        ->get(route('management.inventory.preview.shipments'));

    $respuesta->assertOk()
        ->assertViewHas('envios', fn ($envios): bool => $envios->total() === 1)
        ->assertSee('ENV-SEDE-PRINCIPAL')
        ->assertDontSee('ENV-SEDE-ALTERNATIVA');
    $this->get(route('management.inventory.preview.shipments.show', $envioAjeno))->assertNotFound();
    $this->patchJson(route('management.inventory.shipments.status.update', $envioAjeno), ['estado' => 'preparando'])->assertForbidden();
    $this->patch(route('management.inventory.shipments.status.update', $envioPropio), ['estado' => 'preparando'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->postJson(route('management.products.store'))->assertForbidden();
    $this->postJson(route('management.payments.store'))->assertForbidden();
    $this->get(route('management.roles_permissions'))->assertForbidden();
    $this->assertDatabaseHas('envios_pedidos', ['id' => $envioPropio, 'estado' => 'preparando']);
    $this->assertDatabaseHas('envios_pedidos', ['id' => $envioAjeno, 'estado' => 'pendiente']);
});

it('pagina los envíos consultados y deniega a roles sin acceso administrativo', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    SpanishAccessFixture::grantScreenReadPermission($administrador, 'admin.shipments', 'management.inventory.preview.shipments');

    foreach (range(1, 21) as $numero) {
        crearEnvioParaPrueba($organizacion, 'ENV-PAGINA-'.str_pad((string) $numero, 3, '0', STR_PAD_LEFT));
    }

    $respuesta = $this->withoutVite()->actingAs($administrador)->get(route('management.inventory.preview.shipments'));
    $respuesta->assertOk()
        ->assertViewHas('envios', fn ($envios): bool => $envios->total() === 21 && $envios->count() === 20)
        ->assertSee('page=2');

    $usuarioMarketing = SpanishAccessFixture::user('marketing');
    $this->actingAs($usuarioMarketing)
        ->get(route('management.inventory.preview.shipments'))
        ->assertForbidden();
});

it('actualiza el estado, registra el evento y respeta la idempotencia externa', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    $envioId = crearEnvioParaPrueba($organizacion, 'ENV-ESTADO-001');
    $envio = EnvioPedido::query()->findOrFail($envioId);

    $service = app(ServicioEnviosPedidos::class);
    $event = $service->actualizarEstado($envio, [
        'estado' => 'despachado',
        'descripcion' => 'Despacho confirmado',
        'identificador_externo' => 'evento-001',
        'ocurrido_en' => now()->toDateTimeString(),
    ], $administrador, '127.0.0.1');

    $repeat = $service->actualizarEstado($envio->fresh(), [
        'estado' => 'despachado',
        'descripcion' => 'No debe duplicarse',
        'identificador_externo' => 'evento-001',
    ], $administrador, '127.0.0.1');

    $this->actingAs($administrador)
        ->patchJson(route('management.orders.shipment.status.update', $envioId), ['estado' => 'en_transito', 'identificador_externo' => 'evento-001'])
        ->assertUnprocessable()->assertJsonValidationErrors('identificador_externo');

    expect($repeat->getKey())->toBe($event->getKey())
        ->and(DB::table('envios_pedidos')->where('id', $envioId)->value('estado'))->toBe('despachado')
        ->and(DB::table('eventos_envios_pedidos')->where('envio_pedido_id', $envioId)->where('identificador_externo', 'evento-001')->count())->toBe(1);
});

it('rechaza retrocesos de estado del envio despues del despacho', function (): void {
    prepararEsquemaEnviosParaPrueba();
    $organizacion = SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    $envioId = crearEnvioParaPrueba($organizacion, 'ENV-TRANSICION-001', 'despachado');

    expect(fn (): mixed => app(ServicioEnviosPedidos::class)->actualizarEstado(
        EnvioPedido::query()->findOrFail($envioId),
        ['estado' => 'preparando'],
        $administrador,
        '127.0.0.1',
    ))->toThrow(HttpException::class);

    expect(DB::table('envios_pedidos')->where('id', $envioId)->value('estado'))->toBe('despachado')
        ->and(DB::table('eventos_envios_pedidos')->where('envio_pedido_id', $envioId)->count())->toBe(0);
});
