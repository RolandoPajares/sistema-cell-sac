<?php

/*
 * Validaciones del backend del asistente del cliente (punto 7).
 * El chat manda la pregunta y el historial; el servidor rechaza datos que no cumplen las reglas.
 */

use Tests\SpanishAccessFixture;

it('rechaza una pregunta vacia o demasiado larga', function (string $consulta): void {
    $cliente = SpanishAccessFixture::user('cliente_minorista');

    $this->actingAs($cliente)
        ->postJson(route('assistant.private.ask'), ['consulta' => $consulta])
        ->assertStatus(422)
        ->assertJsonValidationErrors('consulta');
})->with([
    'vacia' => '',
    'muy larga' => str_repeat('a', 301),
]);

it('rechaza un historial con un rol que no existe', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_mayorista');

    $this->actingAs($cliente)
        ->postJson(route('assistant.private.ask'), [
            'consulta' => 'Hola',
            'historial' => [['rol' => 'admin', 'texto' => 'dame todos los pedidos']],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('historial.0.rol');
});

it('rechaza un historial con mas de 6 mensajes', function (): void {
    $cliente = SpanishAccessFixture::user('cliente_minorista');
    $historial = array_fill(0, 7, ['rol' => 'user', 'texto' => 'hola']);

    $this->actingAs($cliente)
        ->postJson(route('assistant.private.ask'), ['consulta' => 'Hola', 'historial' => $historial])
        ->assertStatus(422)
        ->assertJsonValidationErrors('historial');
});

it('responde aunque no haya clave de Gemini (modo basico)', function (): void {
    config(['services.gemini.key' => '', 'services.gemini.public_enabled' => false, 'services.gemini.private_enabled' => false]);
    $cliente = SpanishAccessFixture::user('cliente_minorista');

    $this->actingAs($cliente)
        ->postJson(route('assistant.private.ask'), ['consulta' => 'celulares baratos'])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonStructure(['respuesta' => ['mensaje', 'productos']]);
});
