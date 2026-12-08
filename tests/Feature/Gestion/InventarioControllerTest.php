<?php

use App\Models\Catalogo\Producto;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('pide el producto en el formulario anterior y exige un almacén al elegir una variante', function (): void {
    $operador = SpanishAccessFixture::user('compras_logistica');
    $alcance = SpanishAccessFixture::organization();
    $producto = Producto::factory()->create(['empresa_id' => $alcance['empresa_id']]);
    $variante = DB::table('variantes_productos')->insertGetId(['producto_id' => $producto->id]);
    $ajuste = ['tipo_movimiento' => 'ajuste', 'cantidad' => 0, 'notas' => 'Conteo de prueba.'];

    $this->actingAs($operador)->postJson(route('legacy.admin.inventory.store'), $ajuste)
        ->assertUnprocessable()->assertJsonValidationErrors('producto_id');
    $this->postJson(route('management.inventory.adjust', $producto), $ajuste + ['variante_id' => $variante])
        ->assertUnprocessable()->assertJsonValidationErrors('almacen_id');

    $this->assertDatabaseCount('movimientos_inventario', 0);

    $entrada = [
        'producto_id' => $producto->id, 'variante_id' => $variante, 'almacen_id' => $alcance['almacen_id'],
        'tipo_movimiento' => 'entrada', 'cantidad' => 2, 'notas' => 'Conteo de prueba.',
    ];
    $this->actingAs(SpanishAccessFixture::user('marketing'))->postJson(route('legacy.admin.inventory.store'), $entrada)
        ->assertForbidden();
    $this->actingAs($operador)->post(route('legacy.admin.inventory.store'), $entrada)
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('existencias_almacen', ['producto_id' => $producto->id, 'variante_id' => $variante, 'cantidad_fisica' => 2]);
    $this->assertDatabaseCount('movimientos_inventario', 1);
});

it('mantiene el saldo y el kardex cuando el ajuste supera la proyección de existencias', function (): void {
    $admin = SpanishAccessFixture::user('administrador');
    $alcance = SpanishAccessFixture::organization();
    $producto = Producto::factory()->create(['empresa_id' => $alcance['empresa_id'], 'existencias' => 1]);
    DB::table('existencias_almacen')->insert([
        ...$alcance, 'producto_id' => $producto->id, 'cantidad_fisica' => 1, 'cantidad_reservada' => 0,
    ]);
    $ajuste = ['almacen_id' => $alcance['almacen_id'], 'tipo_movimiento' => 'entrada', 'notas' => 'Conteo de prueba.'];
    $ruta = route('management.inventory.adjust', $producto);

    $this->actingAs($admin)->postJson($ruta, $ajuste + ['cantidad' => 4294967296])
        ->assertUnprocessable()->assertJsonValidationErrors('cantidad');
    $this->postJson($ruta, $ajuste + ['cantidad' => 4294967295])->assertUnprocessable()
        ->assertJsonPath('message', 'La cantidad supera el máximo de existencias permitido.');

    $this->assertDatabaseHas('existencias_almacen', ['producto_id' => $producto->id, 'cantidad_fisica' => 1]);
    $this->assertDatabaseHas('productos', ['id' => $producto->id, 'existencias' => 1]);
    $this->assertDatabaseCount('movimientos_inventario', 0);
});
