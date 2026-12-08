<?php

use App\Models\Catalogo\Producto;
use App\Models\Clientes\Cliente;
use App\Models\Comercio\Cotizacion;
use App\Servicios\Gestion\InventarioLogistica\Productos\ServicioConfiguracionTienda;
use App\Servicios\Gestion\InventarioLogistica\Productos\ServicioPreciosMayoristas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\SpanishAccessFixture;

/**
 * Ejecuta la operación prepararTablasEcommercePersistente definida por la clase EcommercePersistenciaTest.
 *
 * @return void Resultado de la operación.
 */
function prepararTablasEcommercePersistente(): void
{
    Schema::create('precios_mayoristas', function (Blueprint $tabla): void {
        $tabla->id();
        $tabla->unsignedBigInteger('empresa_id');
        $tabla->unsignedInteger('producto_id');
        $tabla->unsignedInteger('variante_id')->nullable();
        $tabla->decimal('precio', 10, 2);
        $tabla->dateTime('vigente_desde');
        $tabla->dateTime('vigente_hasta')->nullable();
        $tabla->string('motivo', 300);
        $tabla->unsignedBigInteger('creado_por_usuario_id')->nullable();
        $tabla->dateTime('creado_en')->nullable();
    });
    Schema::create('configuraciones_tienda', function (Blueprint $tabla): void {
        $tabla->id();
        $tabla->unsignedBigInteger('empresa_id')->unique();
        $tabla->json('configuracion_json');
        $tabla->unsignedBigInteger('actualizado_por_usuario_id')->nullable();
        $tabla->dateTime('creado_en')->nullable();
        $tabla->dateTime('actualizado_en')->nullable();
    });
}

it('registra precios mayoristas por empresa y conserva la vigencia anterior sin solapamientos', function (): void {
    prepararTablasEcommercePersistente();
    $alcance = SpanishAccessFixture::organization();
    $usuario = SpanishAccessFixture::user('administrador');
    $producto = Producto::factory()->create(['empresa_id' => $alcance['empresa_id']]);
    $servicio = app(ServicioPreciosMayoristas::class);

    $anterior = $servicio->registrar([
        'producto_id' => $producto->id, 'precio' => '450.00', 'vigente_desde' => '2026-01-01',
        'vigente_hasta' => null, 'motivo' => 'Precio inicial aprobado',
    ], $usuario, '127.0.0.1');
    $nuevo = $servicio->registrar([
        'producto_id' => $producto->id, 'precio' => '425.00', 'vigente_desde' => '2026-02-01',
        'vigente_hasta' => null, 'motivo' => 'Actualización comercial aprobada',
    ], $usuario, '127.0.0.1');

    expect(DB::table('precios_mayoristas')->where('empresa_id', $alcance['empresa_id'])->count())->toBe(2)
        ->and($anterior->fresh()->vigente_hasta->format('Y-m-d H:i:s'))->toBe('2026-01-31 23:59:59')
        ->and($nuevo->precio)->toBe('425.00')
        ->and(DB::table('registros_auditoria')->where('accion', 'precio_mayorista.registrado')->count())->toBe(2);

    DB::table('precios_mayoristas')->insert([
        'empresa_id' => $alcance['empresa_id'], 'producto_id' => $producto->id, 'variante_id' => null,
        'precio' => '400.00', 'vigente_desde' => '2026-03-01 00:00:00', 'vigente_hasta' => null,
        'motivo' => 'Vigencia futura reservada', 'creado_por_usuario_id' => $usuario->id,
    ]);

    expect(fn () => $servicio->registrar([
        'producto_id' => $producto->id, 'precio' => '410.00', 'vigente_desde' => '2026-02-15',
        'vigente_hasta' => null, 'motivo' => 'Intento de solapamiento',
    ], $usuario, '127.0.0.1'))->toThrow(HttpException::class);
});

it('muestra el precio vigente de la empresa y registra una solicitud mayorista con sede y total', function (): void {
    prepararTablasEcommercePersistente();
    $alcance = SpanishAccessFixture::organization();
    $usuario = SpanishAccessFixture::user('cliente_mayorista');
    $cliente = Cliente::query()->create([
        'usuario_id' => $usuario->id, 'empresa_id' => $alcance['empresa_id'], 'tipo' => 'mayorista',
        'documento' => 'PRUEBA-MAY001', 'nombre_contacto' => 'Distribución de prueba', 'correo' => $usuario->correo,
        'activo' => true, 'creado_en' => now(),
    ]);
    $producto = Producto::factory()->create([
        'empresa_id' => $alcance['empresa_id'], 'nombre' => 'Celular para cotizar', 'categoria' => 'Celulares',
        'activo' => true, 'precio' => 100,
    ]);
    $otraEmpresa = DB::table('empresas')->insertGetId([
        'codigo' => 'MAY-OTRA', 'razon_social' => 'Distribución de otra empresa',
        'activo' => true, 'creado_en' => now(), 'actualizado_en' => now(),
    ]);
    Producto::factory()->create([
        'empresa_id' => $otraEmpresa, 'nombre' => 'Celular de otro catálogo', 'categoria' => 'Celulares',
        'activo' => true,
    ]);
    DB::table('almacenes')->insert([
        'sede_id' => $alcance['sede_id'], 'codigo' => 'SECUNDARIO', 'nombre' => 'Almacén secundario de prueba',
        'activo' => true, 'creado_en' => now(), 'actualizado_en' => now(),
    ]);
    DB::table('precios_mayoristas')->insert([
        'empresa_id' => $alcance['empresa_id'], 'producto_id' => $producto->id, 'precio' => 72.34,
        'vigente_desde' => now()->subDay(),
        'motivo' => 'Precio vigente de prueba',
    ]);

    $this->actingAs($usuario)->get(route('smart.wholesale'))
        ->assertOk()
        ->assertSee('Celular para cotizar')
        ->assertSee('S/ 72.34')
        ->assertSee(route('quotations.index'))
        ->assertDontSee('Celular de otro catálogo')
        ->assertDontSee('10–49 und.');
    $this->get(route('quotations.index'))->assertOk()
        ->assertSee('S/ 72.34')
        ->assertDontSee('Celular de otro catálogo');

    $this->from(route('quotations.index'))->post(route('quotations.store'), [
        'items' => [['producto_id' => $producto->id, 'cantidad' => 3]],
    ])->assertRedirect(route('quotations.index'))->assertSessionHasNoErrors();

    $cotizacion = Cotizacion::query()->sole();
    expect((int) $cotizacion->cliente_id)->toBe($cliente->id)
        ->and((int) $cotizacion->sede_id)->toBe($alcance['sede_id'])
        ->and($cotizacion->estado)->toBe('Pendiente')
        ->and($cotizacion->total)->toBe('217.02')
        ->and($cotizacion->details()->sole()->precio_unitario)->toBe('72.34');
});

it('muestra la habilitación pendiente, permite que gestión apruebe el perfil y valida las cantidades', function (): void {
    $alcance = SpanishAccessFixture::organization();
    $usuario = SpanishAccessFixture::user('cliente_mayorista');
    $cliente = Cliente::query()->create([
        'usuario_id' => $usuario->id, 'empresa_id' => $alcance['empresa_id'], 'tipo' => 'mayorista',
        'tipo_documento' => 'ruc', 'documento' => '20000000001', 'nombre_contacto' => 'Distribución en revisión', 'correo' => $usuario->correo,
        'activo' => false, 'creado_en' => now(),
    ]);
    $producto = Producto::factory()->create([
        'empresa_id' => $alcance['empresa_id'], 'nombre' => 'Celular de habilitación', 'categoria' => 'Celulares',
        'activo' => true,
    ]);

    $this->actingAs($usuario)->get(route('smart.wholesale'))->assertOk()
        ->assertSee('pendiente de habilitación')
        ->assertDontSee('Celular de habilitación');

    $datos = ['cliente_id' => $cliente->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 1]]];

    $this->from(route('quotations.index'))->post(route('quotations.store'), $datos)
        ->assertRedirect(route('quotations.index'))->assertSessionHasErrors('cliente_id');

    $rutaHabilitacion = route('management.customers.update.enable_wholesale', $cliente);
    $this->patch($rutaHabilitacion)->assertForbidden();
    expect($cliente->fresh()->activo)->toBeFalse();

    $administrador = SpanishAccessFixture::user('administrador');
    $this->actingAs($administrador)->get(route('management.customers'))
        ->assertOk()->assertSee('Habilitar perfil mayorista');
    $this->from(route('management.customers'))->patch($rutaHabilitacion)
        ->assertRedirect(route('management.customers'));
    $this->patch($rutaHabilitacion)->assertRedirect();
    expect($cliente->fresh()->activo)->toBeTrue();
    $this->assertDatabaseCount('registros_auditoria', 1);
    $this->assertDatabaseHas('registros_auditoria', ['accion' => 'customer.wholesale_enabled', 'entidad_id' => $cliente->id]);

    $this->actingAs($usuario)->get(route('smart.wholesale'))
        ->assertOk()->assertSee('Celular de habilitación');
    $datos['items'][0]['cantidad'] = 100001;

    $this->from(route('quotations.index'))->post(route('quotations.store'), $datos)
        ->assertRedirect(route('quotations.index'))->assertSessionHasErrors('items.0.cantidad');
    $this->get(route('quotations.index'))->assertOk()->assertSee('cantidad');

    $this->assertDatabaseCount('cotizaciones', 0);
});

it('guarda y combina secciones de tienda dentro de la empresa autorizada', function (): void {
    prepararTablasEcommercePersistente();
    $alcance = SpanishAccessFixture::organization();
    $usuario = SpanishAccessFixture::user('administrador');
    $servicio = app(ServicioConfiguracionTienda::class);

    $servicio->guardar([
        'seccion' => 'general',
        'configuracion' => ['nombre_tienda' => 'Tienda real', 'dominio' => null],
    ], $usuario, '127.0.0.1');
    $registro = $servicio->guardar([
        'seccion' => 'seo',
        'configuracion' => ['titulo' => 'Catálogo real', 'pixel_id' => null],
    ], $usuario, '127.0.0.1');

    expect(DB::table('configuraciones_tienda')->where('empresa_id', $alcance['empresa_id'])->count())->toBe(1)
        ->and($registro->configuracion_json)->toMatchArray([
            'general' => ['nombre_tienda' => 'Tienda real', 'dominio' => null],
            'seo' => ['titulo' => 'Catálogo real', 'pixel_id' => null],
        ])
        ->and(DB::table('registros_auditoria')->where('accion', 'configuracion_tienda.actualizada')->count())->toBe(2);
});

it('rechaza guardar preferencias de tienda sin el permiso vigente', function (): void {
    prepararTablasEcommercePersistente();
    SpanishAccessFixture::organization();
    $usuario = SpanishAccessFixture::user('cliente_minorista');

    expect(fn () => app(ServicioConfiguracionTienda::class)->guardar([
        'seccion' => 'general', 'configuracion' => ['nombre_tienda' => 'No autorizado'],
    ], $usuario, null))->toThrow(HttpException::class);

    expect(DB::table('configuraciones_tienda')->count())->toBe(0);
});
