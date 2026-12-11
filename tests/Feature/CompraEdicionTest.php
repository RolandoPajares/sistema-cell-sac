<?php

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\Compras\Compra;
use App\Models\Compras\DetalleCompra;
use App\Models\Compras\Proveedor;
use App\Servicios\Gestion\Comercial\Compras\ServicioCompras;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\SpanishAccessFixture;

it('desglosa el IGV incluido al registrar sin aumentar el costo ingresado', function (): void {
    $actor = SpanishAccessFixture::user('administrador');
    $scope = SpanishAccessFixture::organization();
    $supplier = Proveedor::create(['nombre' => 'Proveedor con IGV incluido', 'ruc' => 'RUC-IGV-001', 'correo' => 'igv@example.test', 'activo' => true, 'creado_en' => now(), 'empresa_id' => $scope['empresa_id']]);
    $category = Categoria::factory()->create(['empresa_id' => $scope['empresa_id']]);
    $product = Producto::factory()->create(['empresa_id' => $scope['empresa_id'], 'categoria_id' => $category->id]);

    $purchase = app(ServicioCompras::class)->registrar([
        'proveedor_id' => $supplier->id,
        'fecha_compra' => '2026-11-05',
        'items' => [[
            'producto_id' => $product->id,
            'cantidad' => 1,
            'costo_unitario' => '118.00',
            'descuento' => '0.00',
            'impuesto' => '999.00',
        ]],
    ], $actor, str_repeat('d', 64), null);

    expect((float) $purchase->total)->toBe(118.0);
    $this->assertDatabaseHas('detalles_compras', [
        'compra_id' => $purchase->id,
        'impuesto' => 18.0,
        'total_linea' => 118.0,
    ]);
});

it('actualiza una compra pendiente sin duplicar su encabezado ni sus detalles', function (): void {
    $actor = SpanishAccessFixture::user('administrador');
    $scope = SpanishAccessFixture::organization();
    $supplier = Proveedor::create(['nombre' => 'Proveedor de edición', 'ruc' => 'RUC-EDICION-01', 'correo' => 'edicion@example.test', 'activo' => true, 'creado_en' => now(), 'empresa_id' => $scope['empresa_id']]);
    $category = Categoria::factory()->create(['empresa_id' => $scope['empresa_id']]);
    $firstProduct = Producto::factory()->create(['empresa_id' => $scope['empresa_id'], 'categoria_id' => $category->id]);
    $secondProduct = Producto::factory()->create(['empresa_id' => $scope['empresa_id'], 'categoria_id' => $category->id]);
    $purchase = Compra::create([
        'proveedor_id' => $supplier->id,
        'creado_por_usuario_id' => $actor->id,
        'empresa_id' => $scope['empresa_id'],
        'sede_id' => $scope['sede_id'],
        'almacen_id' => $scope['almacen_id'],
        'total' => 20,
        'estado' => 'Pendiente',
        'fecha_compra' => '2026-11-01',
        'activo' => true,
        'creado_en' => now(),
    ]);
    DetalleCompra::create(['compra_id' => $purchase->id, 'producto_id' => $firstProduct->id, 'cantidad' => 1, 'costo_unitario' => 20]);

    $this->actingAs($actor)->put(route('management.purchases.update', $purchase), [
        'proveedor_id' => $supplier->id,
        'fecha_compra' => '2026-11-05',
        'moneda' => 'PEN',
        'items' => [[
            'producto_id' => $secondProduct->id,
            'cantidad' => 2,
            'costo_unitario' => '15.00',
            'descuento' => '2.00',
            'impuesto' => '1.00',
        ]],
    ])->assertRedirect();

    expect(Compra::query()->count())->toBe(1)
        ->and($purchase->fresh()->fecha_compra->toDateString())->toBe('2026-11-05')
        ->and((float) $purchase->fresh()->total)->toBe(28.0);
    $this->assertDatabaseHas('detalles_compras', ['compra_id' => $purchase->id, 'producto_id' => $secondProduct->id, 'cantidad' => 2]);
    $this->assertDatabaseHas('detalles_compras', ['compra_id' => $purchase->id, 'impuesto' => 4.27, 'total_linea' => 28.0]);
    $this->assertDatabaseMissing('detalles_compras', ['compra_id' => $purchase->id, 'producto_id' => $firstProduct->id]);
    $this->assertDatabaseHas('registros_auditoria', ['accion' => 'compra.actualizada', 'entidad' => 'compras', 'entidad_id' => $purchase->id]);
});

it('bloquea la edición de una compra que tiene una cuenta por pagar en la tabla real', function (): void {
    Schema::create('cuentas_por_pagar', function (Blueprint $tabla): void {
        $tabla->id();
        $tabla->unsignedInteger('compra_id')->unique();
    });

    $actor = SpanishAccessFixture::user('administrador');
    $scope = SpanishAccessFixture::organization();
    $supplier = Proveedor::create([
        'nombre' => 'Proveedor con cuenta por pagar',
        'ruc' => 'RUC-CUENTA-01',
        'correo' => 'cuenta-edicion@example.test',
        'activo' => true,
        'creado_en' => now(),
        'empresa_id' => $scope['empresa_id'],
    ]);
    $category = Categoria::factory()->create(['empresa_id' => $scope['empresa_id']]);
    $product = Producto::factory()->create(['empresa_id' => $scope['empresa_id'], 'categoria_id' => $category->id]);
    $purchase = Compra::create([
        'proveedor_id' => $supplier->id,
        'creado_por_usuario_id' => $actor->id,
        'empresa_id' => $scope['empresa_id'],
        'sede_id' => $scope['sede_id'],
        'almacen_id' => $scope['almacen_id'],
        'total' => 20,
        'estado' => 'Pendiente',
        'fecha_compra' => '2026-11-01',
        'activo' => true,
        'creado_en' => now(),
    ]);
    DB::table('cuentas_por_pagar')->insert(['compra_id' => $purchase->id]);

    $excepcion = null;

    try {
        app(ServicioCompras::class)->actualizar($purchase, [
            'proveedor_id' => $supplier->id,
            'fecha_compra' => '2026-11-05',
            'moneda' => 'PEN',
            'items' => [[
                'producto_id' => $product->id,
                'cantidad' => 1,
                'costo_unitario' => '20.00',
                'descuento' => '0.00',
                'impuesto' => '0.00',
            ]],
        ], $actor, null);
    } catch (HttpException $error) {
        $excepcion = $error;
    }

    expect($excepcion)->toBeInstanceOf(HttpException::class)
        ->and($excepcion?->getStatusCode())->toBe(409);
});
