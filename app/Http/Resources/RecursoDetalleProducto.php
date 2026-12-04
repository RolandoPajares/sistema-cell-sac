<?php

namespace App\Http\Resources;

use App\Models\Catalogo\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecursoDetalleProducto extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        // Reutiliza el formato de lista y agrega la información exclusiva del detalle.
        /** @var Producto $product */
        $product = $this->resource['product'];

        return [
            ...(new RecursoProducto($product))->toArray($request),
            'category_id' => (int) $product->categoria_id,
            'gallery' => $this->resource['imageItems']->all(),
            'features' => $product->features->map(static fn ($feature): array => [
                'name' => $feature->nombre,
                'value' => $feature->valor,
            ])->values()->all(),
            'variants' => $this->resource['variantData']->all(),
            'sale_price' => $this->resource['salePrice'],
            'original_price' => $this->resource['originalPrice'],
            'discount' => $this->resource['discount'],
            'sku' => $this->resource['primarySku'],
            'color' => $this->resource['productColor'],
            'visual_type' => $this->resource['visualType'],
            'rating_average' => $this->resource['averageRating'],
            'rating_count' => $this->resource['reviewCount'],
            'user_rating' => $this->resource['userRating'],
            'is_favorite' => $this->resource['isFavorite'],
            'related' => $this->resource['relatedProducts']->map(static fn (Producto $related): array => [
                ...(new RecursoProducto($related))->toArray($request),
                'category_id' => (int) $related->categoria_id,
                'cart_url' => route('cart.add', $related),
            ])->values()->all(),
        ];
    }
}
