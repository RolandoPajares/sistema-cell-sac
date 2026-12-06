<?php

use App\Models\Catalogo\Producto;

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
