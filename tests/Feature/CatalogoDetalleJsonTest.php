<?php

use App\Models\Catalogo\Producto;
use App\Models\User;

it('renderiza el detalle comercial desde HTML y conserva el contrato JSON', function (): void {
    $product = Producto::factory()->create([
        'nombre' => 'Modelo de prueba API', 'descripcion' => 'Descripción verificable',
        'marca' => 'Marca QA', 'precio' => 300, 'precio_original' => 400,
        'precio_oferta' => 250, 'color' => 'Azul', 'almacenamiento' => '128 GB',
    ]);
    $product->images()->create(['ruta_imagen' => 'productos/qa.png', 'orden' => 0]);
    $product->features()->create(['nombre' => 'Pantalla', 'valor' => 'OLED']);
    $variant = $product->variants()->create(['nombre_color' => 'Azul', 'codigo_sku' => 'QA-128', 'existencias' => 3]);
    $variant->images()->create(['ruta_imagen' => 'productos/qa-variante.png', 'orden' => 0]);
    Producto::factory()->create(['categoria_id' => $product->categoria_id, 'marca' => 'Marca QA']);

    $this->get(route('catalog.show', $product))->assertOk()
        ->assertSee('data-render-mode="hybrid"', false)
        ->assertSee('Modelo de prueba API')
        ->assertSee('S/ 250.00');
    $this->getJson(route('api.v1.catalog.show', $product))->assertOk()
        ->assertJsonPath('data.name', 'Modelo de prueba API')
        ->assertJsonPath('data.description', 'Descripción verificable')
        ->assertJsonPath('data.features.0.value', 'OLED')
        ->assertJsonPath('data.variants.0.sku', 'QA-128')
        ->assertJsonPath('data.variants.0.id', $variant->id)
        ->assertJsonPath('data.rating_count', 0)
        ->assertJsonPath('data.is_favorite', false)
        ->assertJsonStructure(['data' => ['gallery', 'related', 'stock', 'sale_price', 'original_price', 'discount', 'rating_average', 'user_rating']]);
    $this->get(route('catalog.show', ['product' => $product, 'render' => 'html']))
        ->assertOk()->assertSee('data-render-mode="hybrid"', false)
        ->assertSee('Modelo de prueba API')
        ->assertSee('OLED');
});

it('aísla favorito y valoración personales del detalle entre dos cuentas', function (): void {
    $product = Producto::factory()->create();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $product->favorites()->create(['usuario_id' => $owner->id]);
    $product->reviews()->create(['usuario_id' => $owner->id, 'valoracion' => 5]);

    $this->getJson(route('api.v1.catalog.show', $product))->assertOk()
        ->assertJsonPath('data.user_rating', 0)->assertJsonPath('data.is_favorite', false)
        ->assertJsonPath('data.rating_count', 1);
    $this->actingAs($other)->getJson(route('api.v1.catalog.show', $product))->assertOk()
        ->assertJsonPath('data.user_rating', 0)->assertJsonPath('data.is_favorite', false);
    $this->actingAs($owner)->getJson(route('api.v1.catalog.show', $product))->assertOk()
        ->assertJsonPath('data.user_rating', 5)->assertJsonPath('data.is_favorite', true)
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('rechaza productos inactivos y ausentes en ambos flujos', function (): void {
    $product = Producto::factory()->create(['activo' => false]);
    $this->get(route('catalog.show', $product))->assertNotFound();
    $this->getJson(route('api.v1.catalog.show', $product))->assertNotFound();
    $this->getJson(route('api.v1.catalog.show', 999999))->assertNotFound();
});

it('mantiene los campos literales en JSON y deja el escape al cliente', function (): void {
    $payload = '<img src=x onerror=alert(1)>';
    $product = Producto::factory()->create([
        'nombre' => $payload, 'marca' => $payload, 'descripcion' => $payload,
    ]);
    $product->features()->create(['nombre' => $payload, 'valor' => $payload]);

    $this->get(route('catalog.show', ['product' => $product, 'render' => 'html']))
        ->assertOk()->assertSee('data-render-mode="hybrid"', false)
        ->assertDontSee($payload, false);
    $this->getJson(route('api.v1.catalog.show', $product))->assertOk()
        ->assertJsonPath('data.name', $payload)
        ->assertJsonPath('data.features.0.value', $payload);
});

it('rechaza rutas de imagen con segmentos fuera del directorio público', function (): void {
    expect(Producto::urlPublicaDeImagen('assets/../.env'))->toBeNull()
        ->and(Producto::urlPublicaDeImagen('storage\\..\\..\\.env'))->toBeNull()
        ->and(Producto::urlPublicaDeImagen('assets/catalogo/telefono.png'))->toBeString();
});
