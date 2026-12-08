<?php

namespace App\Servicios\SEO;

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use Illuminate\Support\Str;

final class ServicioMetadatosSeo
{
    /**
     * @return array{title: string, description: string, canonical: string, image: ?string, type: string}
     */
    public function paraPagina(string $title, string $description, string $canonical, ?string $image = null): array
    {
        return [
            'title' => $title,
            'description' => Str::limit(trim($description), 160, ''),
            'canonical' => $canonical,
            'image' => $image,
            'type' => 'website',
        ];
    }

    /**
     * @return array{title: string, description: string, canonical: string, image: ?string, type: string}
     */
    public function paraProducto(Producto $producto, string $canonical): array
    {
        $nombre = trim(implode(' ', array_filter([$producto->marca, $producto->nombre])));
        $description = $producto->descripcion ?: sprintf(
            'Conoce %s, revisa su precio vigente y disponibilidad en Technology Cell.',
            $nombre
        );

        return [
            'title' => $nombre.' | Technology Cell',
            'description' => Str::limit(trim($description), 160, ''),
            'canonical' => $canonical,
            'image' => $producto->url_imagen_principal,
            'type' => 'product',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function datosEstructuradosPagina(string $canonical, string $name, string $type = 'WebPage'): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $this->organizacion(),
                [
                    '@type' => $type,
                    '@id' => $canonical.'#webpage',
                    'url' => $canonical,
                    'name' => $name,
                    'isPartOf' => ['@id' => url('/').'#organization'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function datosEstructuradosProducto(Producto $producto, string $canonical): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $this->organizacion(),
                [
                    '@type' => 'Product',
                    '@id' => $canonical.'#product',
                    'name' => trim(implode(' ', array_filter([$producto->marca, $producto->nombre]))),
                    'url' => $canonical,
                    'brand' => [
                        '@type' => 'Brand',
                        'name' => $producto->marca,
                    ],
                    'offers' => [
                        '@type' => 'Offer',
                        'url' => $canonical,
                        'priceCurrency' => 'PEN',
                        'price' => (string) $producto->effective_price,
                        'availability' => (int) ($producto->existencias_disponibles ?? 0) > 0
                            ? 'https://schema.org/InStock'
                            : 'https://schema.org/OutOfStock',
                        'itemCondition' => 'https://schema.org/NewCondition',
                    ],
                ],
                $this->breadcrumb($canonical, (string) $producto->nombre),
            ],
        ];

        $image = $producto->url_imagen_principal;
        if ($image !== null) {
            $data['@graph'][1]['image'] = [$image];
        }

        $statistics = $this->reviewStatistics($producto);
        if ($statistics !== null) {
            $data['@graph'][1]['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $statistics['average'],
                'reviewCount' => $statistics['count'],
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public function datosEstructuradosCategoria(Categoria $categoria, string $canonical): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $this->organizacion(),
                ['@type' => 'CollectionPage', '@id' => $canonical.'#webpage', 'url' => $canonical, 'name' => $categoria->nombre,
                    'description' => Str::limit(trim((string) $categoria->descripcion), 300, ''),
                    'isPartOf' => ['@id' => url('/').'#organization']],
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Catálogo', 'item' => route('catalog.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $categoria->nombre, 'item' => $canonical],
                ]],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function organizacion(): array
    {
        return [
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => (string) config('app.name'),
            'url' => url('/'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function breadcrumb(string $canonical, string $productName): array
    {
        return [
            '@type' => 'BreadcrumbList',
            '@id' => $canonical.'#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Catálogo', 'item' => route('catalog.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $productName, 'item' => $canonical],
            ],
        ];
    }

    /**
     * @return array{average: float, count: int}|null
     */
    private function reviewStatistics(Producto $producto): ?array
    {
        if (! $producto->relationLoaded('reviews')) {
            return null;
        }

        $reviews = $producto->reviews->filter(fn ($review): bool => $review->valoracion !== null);
        if ($reviews->isEmpty()) {
            return null;
        }

        return [
            'average' => round((float) $reviews->avg('valoracion'), 1),
            'count' => $reviews->count(),
        ];
    }
}
