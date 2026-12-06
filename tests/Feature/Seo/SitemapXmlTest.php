<?php

use App\Models\Catalogo\Producto;

it('publica un XML bien formado sin incluir productos no publicados', function (): void {
    $activeProduct = Producto::factory()->create(['activo' => true]);
    $inactiveProduct = Producto::factory()->create(['activo' => false]);

    $response = $this->get(route('seo.sitemap'));
    $document = new DOMDocument;
    $previousErrorMode = libxml_use_internal_errors(true);
    $isValidXml = $document->loadXML($response->getContent());
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorMode);

    expect($response->status())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('application/xml')
        ->and($isValidXml)->toBeTrue()
        ->and($response->getContent())->toContain(route('catalog.show', $activeProduct))
        ->not->toContain(route('catalog.show', $inactiveProduct));
});
