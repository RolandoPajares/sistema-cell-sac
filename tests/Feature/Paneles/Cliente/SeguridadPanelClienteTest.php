<?php

/*
 * Seguridad del panel de cliente (punto 10): XSS, CSRF y SQL Injection.
 */

use App\Models\Catalogo\Producto;
use Tests\SpanishAccessFixture;

it('escapa el nombre del cliente para que no se ejecute codigo (XSS)', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $cliente->forceFill(['nombre' => '<script>alert(1)</script>'])->save();

    $this->actingAs($cliente)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('el mini chat del panel lleva el token CSRF en su formulario', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_mayorista');

    $this->actingAs($cliente)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-mini-chat', false)
        ->assertSee('name="_token"', false)
        ->assertSee(route('assistant.private.ask'), false);
});

it('no se rompe ni filtra datos con una pregunta que intenta SQL Injection', function (): void {
    config(['services.gemini.key' => '', 'services.gemini.public_enabled' => false, 'services.gemini.private_enabled' => false]);
    $cliente = SpanishAccessFixture::user('cliente_minorista');

    $this->actingAs($cliente)
        ->postJson(route('assistant.private.ask'), ['consulta' => "celular' OR '1'='1'; DROP TABLE productos; --"])
        ->assertOk()
        ->assertJsonPath('ok', true);

    // la tabla sigue existiendo despues de la consulta
    expect(Producto::query()->count())->toBeInt();
});
