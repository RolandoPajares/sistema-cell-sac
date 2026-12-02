<?php

/*
 * Pruebas del panel de clientes minoristas y mayoristas.
 * Revisan las sesiones (punto 8), los roles (punto 9) y el caso de un cliente sin pedidos (punto 6).
 */

use App\Models\Comercio\Pedido;
use Tests\SpanishAccessFixture;

it('manda al login a un visitante que intenta entrar al panel de cliente', function (string $ruta): void {
    $this->get(route($ruta))->assertRedirect(route('login'));
})->with(['dashboard', 'account.profile.show', 'orders.index', 'assistant.private']);

it('muestra el panel a los clientes minoristas y mayoristas con la clase de su rol', function (string $rol): void {
    $cliente = SpanishAccessFixture::user($rol);

    $this->actingAs($cliente)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('paneles.dashboard')
        ->assertSee('rol-'.str_replace('_', '-', $rol), false);
})->with(['cliente_minorista', 'cliente_mayorista']);

it('muestra el panel sin errores a un cliente que todavia no tiene pedidos', function (string $rol): void {
    $cliente = SpanishAccessFixture::user($rol);

    expect(Pedido::query()->where('usuario_id', $cliente->id)->exists())->toBeFalse();

    $this->actingAs($cliente)->get(route('dashboard'))->assertOk();
    $this->actingAs($cliente)->get(route('orders.index'))->assertOk();
})->with(['cliente_minorista', 'cliente_mayorista']);

it('no deja entrar a un cliente al panel de administracion', function (string $rol): void {
    $cliente = SpanishAccessFixture::user($rol);

    $this->actingAs($cliente)->get(route('management.products'))->assertForbidden();
})->with(['cliente_minorista', 'cliente_mayorista']);
