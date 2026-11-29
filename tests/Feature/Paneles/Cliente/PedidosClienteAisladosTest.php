<?php

/*
 * Prueba de BOLA (punto 9 y 10): un cliente no puede ver ni cambiar el pedido de otro cliente
 * aunque cambie el numero del pedido en la URL.
 */

use App\Models\Comercio\Pedido;
use Tests\SpanishAccessFixture;

function pedidoDeOtroCliente(): Pedido
{
    $dueno = SpanishAccessFixture::user('cliente_minorista');

    return Pedido::create([
        'usuario_id' => $dueno->id,
        'total' => 500,
        'subtotal' => 500,
        'descuento' => 0,
        'estado' => 'Pendiente',
        'creado_en' => now(),
    ]);
}

it('no deja que un cliente vea el pedido de otro cliente', function (string $rol): void {
    $pedido = pedidoDeOtroCliente();
    $intruso = SpanishAccessFixture::user($rol);

    $this->actingAs($intruso)->get(route('orders.show', $pedido))->assertForbidden();
})->with(['cliente_minorista', 'cliente_mayorista']);

it('no deja que un cliente cambie el estado del pedido de otro cliente', function (string $rol): void {
    $pedido = pedidoDeOtroCliente();
    $intruso = SpanishAccessFixture::user($rol);

    $this->actingAs($intruso)
        ->patch(route('orders.status', $pedido), ['estado' => 'Cancelado'])
        ->assertForbidden();

    expect($pedido->fresh()->estado)->toBe('Pendiente');
})->with(['cliente_minorista', 'cliente_mayorista']);
