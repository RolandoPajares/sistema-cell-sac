<?php

use App\Models\Catalogo\Producto;

it('renderiza productos reales en el HTML inicial del catálogo', function (): void {
    $product = Producto::factory()->create([
        'marca' => 'Samsung',
        'nombre' => 'Galaxy HTML',
        'descripcion' => 'Producto renderizado desde el servidor.',
    ]);

    $response = $this->get(route('catalog.index'));

    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('data-render-mode="hybrid"', false)
        ->assertSee('data-initial-rendered="true"', false)
        ->assertSee('Galaxy HTML')
        ->assertSee(route('catalog.show', $product), false)
        ->assertDontSee('Cargando productos', false);
});

it('mantiene la respuesta JSON del catálogo con un Content-Type explícito', function (): void {
    $response = $this->getJson(route('api.v1.catalog.index'));

    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure(['data', 'links', 'meta', 'filters']);
});
