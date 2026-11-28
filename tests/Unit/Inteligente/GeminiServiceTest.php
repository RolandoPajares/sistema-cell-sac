<?php

use App\Servicios\Inteligente\GeminiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

it('ejecuta una herramienta declarada y completa la respuesta con Gemini', function (): void {
    config()->set('services.gemini.enabled', true);
    config()->set('services.gemini.key', 'test-key');
    config()->set('services.gemini.public_enabled', true);
    config()->set('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models/test:generateContent');

    Http::preventStrayRequests();
    Http::fakeSequence('generativelanguage.googleapis.com/*')
        ->push(['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'catalogo_productos_publicos', 'args' => ['consulta' => 'cargador']]]]]]]])
        ->push(['candidates' => [['content' => ['parts' => [['text' => 'Resultado autorizado.']]]]]]);

    $respuesta = app(GeminiService::class)->responderConHerramientas(
        'Busca un cargador',
        ['ambito' => 'publico'],
        [['name' => 'catalogo_productos_publicos', 'description' => 'catálogo', 'parameters' => ['type' => 'OBJECT']]],
        fn (string $nombre, array $argumentos): array => ['ok' => $nombre === 'catalogo_productos_publicos', 'consulta' => $argumentos['consulta'] ?? null],
    );

    expect($respuesta)->toBe('Resultado autorizado.');
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key') && $request->header('x-goog-api-key') === ['test-key']);
});

it('no propaga al navegador la indisponibilidad de Gemini', function (): void {
    config()->set('services.gemini.enabled', true);
    config()->set('services.gemini.key', 'test-key');
    config()->set('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models/test:generateContent');

    Http::preventStrayRequests();
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 429)]);

    $respuesta = app(GeminiService::class)->responderConHerramientas('consulta', [], []);

    expect($respuesta)->toBeNull();
});

it('no realiza llamadas cuando la integración está deshabilitada', function (): void {
    config()->set('services.gemini.enabled', false);
    Http::preventStrayRequests();

    $respuesta = app(GeminiService::class)->responderConHerramientas('consulta', [], []);

    expect($respuesta)->toBeNull();
});
