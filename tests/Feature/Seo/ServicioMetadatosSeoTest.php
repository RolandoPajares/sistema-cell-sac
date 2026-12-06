<?php

use App\Models\Catalogo\Producto;
use App\Models\Catalogo\ResenaProducto;
use App\Servicios\SEO\ServicioMetadatosSeo;
use Illuminate\Support\Facades\Blade;

it('genera metadatos de producto con el precio y la imagen reales', function (): void {
    $producto = Producto::make([
        'marca' => 'Samsung',
        'nombre' => 'Galaxy A55',
        'descripcion' => 'Descripción real del producto.',
        'precio' => 1299.90,
        'url_imagen' => 'catalogo/galaxy-a55.jpg',
    ]);
    $producto->setAttribute('existencias_disponibles', 4);

    $servicio = new ServicioMetadatosSeo;
    $metadata = $servicio->paraProducto($producto, 'http://localhost/catalogo/1');
    $structuredData = $servicio->datosEstructuradosProducto($producto, 'http://localhost/catalogo/1');

    expect($metadata['title'])->toBe('Samsung Galaxy A55 | Technology Cell')
        ->and($metadata['description'])->toBe('Descripción real del producto.')
        ->and($structuredData['@graph'][1]['offers']['price'])->toBe('1299.90')
        ->and($structuredData['@graph'][1]['offers']['availability'])->toBe('https://schema.org/InStock');
});

it('omite valoraciones estructuradas cuando las reseñas no fueron cargadas', function (): void {
    $producto = Producto::make([
        'marca' => 'Apple',
        'nombre' => 'iPhone',
        'precio' => 2000,
    ]);

    $structuredData = (new ServicioMetadatosSeo)->datosEstructuradosProducto($producto, 'http://localhost/catalogo/2');

    expect($structuredData['@graph'][1])->not->toHaveKey('aggregateRating');
});

it('renderiza robots y etiquetas sociales según la indexabilidad recibida', function (): void {
    $metadata = [
        'title' => 'Catálogo | Technology Cell',
        'description' => 'Catálogo público.',
        'canonical' => 'http://localhost/catalogo',
        'image' => null,
        'type' => 'website',
    ];

    $html = Blade::render('<x-seo.metadatos :metadata="$metadata" :indexable="false" />', compact('metadata'));

    expect($html)->toContain('name="robots" content="noindex,nofollow"')
        ->toContain('property="og:title" content="Catálogo | Technology Cell"')
        ->toContain('rel="canonical" href="http://localhost/catalogo"');
});

it('incluye las entidades comerciales solo con datos reales', function (): void {
    $producto = Producto::make([
        'marca' => 'Samsung',
        'nombre' => 'Galaxy A55',
        'precio' => 1299.90,
    ]);
    $producto->setAttribute('existencias_disponibles', 0);
    $producto->setRelation('reviews', collect([
        ResenaProducto::make(['valoracion' => 5]),
        ResenaProducto::make(['valoracion' => 4]),
    ]));

    $data = (new ServicioMetadatosSeo)->datosEstructuradosProducto($producto, 'http://localhost/catalogo/3');
    $types = collect($data['@graph'])->pluck('@type')->all();

    expect($types)->toContain('Organization', 'Product', 'BreadcrumbList')
        ->and($data['@graph'][1]['offers']['price'])->toBe('1299.90')
        ->and($data['@graph'][1]['offers']['availability'])->toBe('https://schema.org/OutOfStock')
        ->and($data['@graph'][1]['aggregateRating']['ratingValue'])->toBe(4.5)
        ->and($data['@graph'][1]['aggregateRating']['reviewCount'])->toBe(2);
});
