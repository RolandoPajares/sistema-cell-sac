<?php

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;

it('publica metadatos y datos estructurados en la página de inicio', function (): void {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route('home').'"', false)
        ->assertSee('application/ld+json', false)
        ->assertSee('"WebSite"', false);
});

it('renderiza productos en HTML inicial y expone paginación rastreable', function (): void {
    $products = Producto::factory()->count(22)->create(['nombre' => 'Producto visible SEO']);

    $this->get(route('catalog.index'))->assertOk()
        ->assertSee('Producto visible SEO')
        ->assertSee(route('catalog.show', $products->first()), false)
        ->assertSee('rel="next"', false);
});

it('publica categorías descriptivas con canonical y sitemap', function (): void {
    $category = Categoria::factory()->create([
        'nombre' => 'Celulares Android',
        'descripcion' => 'Celulares Android disponibles en la tienda.',
    ]);
    Producto::factory()->create(['categoria_id' => $category->id, 'nombre' => 'Android destacado']);
    $url = route('catalog.category', [$category->id, 'celulares-android']);

    $this->get($url)->assertOk()
        ->assertSee('<link rel="canonical" href="'.$url.'"', false)
        ->assertSee('Android destacado');

    $this->get(route('seo.sitemap'))->assertOk()->assertSee($url, false);
});

it('sirve robots y marca como no indexables las rutas privadas', function (): void {
    $this->get(route('seo.robots'))->assertOk()
        ->assertSee('Disallow: /gestion')
        ->assertSee(route('seo.sitemap'));

    $this->get('/gestion')->assertHeader('X-Robots-Tag', 'noindex, follow');
});

it('publica metadatos y datos estructurados en las páginas informativas', function (): void {
    $response = $this->get(route('pages.about'));

    $response->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route('pages.about').'"', false)
        ->assertSee('application/ld+json', false);
});

it('publica metadatos para recomendaciones y las mantiene fuera del índice', function (): void {
    $response = $this->get(route('recommendations'));

    $response->assertOk()
        ->assertSee('<title>Recomendaciones de productos | Technology Cell</title>', false)
        ->assertSee('name="robots" content="noindex,nofollow"', false)
        ->assertSee('<link rel="canonical" href="'.route('recommendations').'"', false)
        ->assertSee('"CollectionPage"', false);
});

it('publica un sitemap XML con páginas públicas y solo productos activos', function (): void {
    $activeProduct = Producto::factory()->create(['nombre' => 'Producto indexable', 'activo' => true]);
    $inactiveProduct = Producto::factory()->create(['nombre' => 'Producto oculto', 'activo' => false]);

    $response = $this->get(route('seo.sitemap'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertHeader('Cache-Control', 'max-age=300, public')
        ->assertSee('<urlset', false)
        ->assertSee(route('home'), false)
        ->assertDontSee(route('recommendations'), false)
        ->assertSee(route('catalog.show', $activeProduct), false)
        ->assertDontSee(route('catalog.show', $inactiveProduct), false);
});
