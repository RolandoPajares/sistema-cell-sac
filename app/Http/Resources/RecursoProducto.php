<?php

namespace App\Http\Resources;

use App\Models\Catalogo\ImagenProducto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Define la responsabilidad de la clase RecursoProducto dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class RecursoProducto extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        // Define las propiedades públicas que JavaScript recibirá para construir cada tarjeta.
        // Evita exponer columnas internas del modelo que no necesita la vista pública.
        return [
            'id' => (int) $this->id,
            'brand' => $this->marca,
            'name' => $this->nombre,
            'description' => $this->descripcion,
            'price' => (float) $this->effective_price,
            'stock' => (int) ($this->existencias_disponibles ?? 0),
            'image_path' => $this->url_imagen,
            'image_url' => $this->url_imagen_principal,
            'detail_url' => route('catalog.show', $this->id),
            'category_name' => $this->category?->nombre ?: 'Sin categoría',
            'storage' => $this->almacenamiento,
            'badge' => $this->etiqueta,
            'original_price' => (float) ($this->precio_original ?? $this->precio),
            'discount' => (float) ($this->precio_original ?? $this->precio) > (float) $this->effective_price
                ? round((1 - (float) $this->effective_price / (float) ($this->precio_original ?? $this->precio)) * 100)
                : 0,
            'variants' => $this->whenLoaded('variants', fn (): array => $this->variants->map(fn ($variant): array => [
                'id' => (int) $variant->id,
                'label' => $variant->nombre_color ?: "Variante {$variant->id}",
            ])->values()->all()),
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category === null ? null : [
                'id' => (int) $this->category->id,
                'name' => $this->category->nombre,
            ]),
            'images' => $this->whenLoaded('images', fn (): array => $this->images
                ->map(fn (ImagenProducto $image): array => [
                    'path' => $image->ruta_imagen,
                    'order' => (int) $image->orden,
                ])
                ->values()
                ->all()),
        ];
    }
}
