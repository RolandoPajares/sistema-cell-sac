<?php

use App\Models\Catalogo\Producto;

it('publica metadatos y datos estructurados en la página de inicio', function (): void {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route('home').'"', false)
        ->assertSee('application/ld+json', false)
        ->assertSee('"WebSite"', false);
});

it('publica metadatos y datos estructurados en las páginas informativas', function (): void {
    $response = $this->get(route('pages.about'));

    $response->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route('pages.about').'"', false)
        ->assertSee('application/ld+json', false);
});

it('publica un sitemap XML con páginas públicas y solo productos activos', function (): void {
    $activeProduct = Producto::factory()->create(['nombre' => 'Producto indexable', 'activo' => true]);
    $inactiveProduct = Producto::factory()->create(['nombre' => 'Producto oculto', 'activo' => false]);

    $response = $this->get(route('seo.sitemap'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<urlset', false)
        ->assertSee(route('home'), false)
        ->assertSee(route('catalog.show', $activeProduct), false)
        ->assertDontSee(route('catalog.show', $inactiveProduct), false);
});
