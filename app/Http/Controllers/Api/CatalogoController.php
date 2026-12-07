<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Compartidos\Catalogo\FiltroCatalogoRequest;
use App\Http\Resources\RecursoDetalleProducto;
use App\Http\Resources\RecursoProducto;
use App\Models\Catalogo\Producto;
use App\Servicios\Compartidos\Catalogo\ServicioCatalogo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Define la responsabilidad de la clase CatalogoController dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class CatalogoController extends ApiController
{
    /**
     * Obtiene y prepara la información solicitada para la operación.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @param  mixed  $catalogService  Parámetro recibido por la operación.
     * @return AnonymousResourceCollection Resultado de la operación.
     */
    public function index(FiltroCatalogoRequest $request, ServicioCatalogo $catalogService): AnonymousResourceCollection
    {
        // El servicio construye la consulta ORM; el controlador solo coordina la respuesta.
        // En el ejemplo de la exposición, validated() entrega q=Samsung al servicio.
        $products = $catalogService
            ->query($request->validated())
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        // Completa cada producto con la disponibilidad que necesita la tarjeta del catálogo.
        $catalogService->agregarDisponibilidad($products->getCollection(), $request->user());

        // Prepara las opciones y conteos de filtros que viajarán junto con los productos.
        $filters = $request->validated();
        $options = $catalogService->filterOptions();
        $facets = $catalogService->facets($filters, $options);
        $options = $catalogService->contextualizarOpciones($options, $facets, $filters);

        // Delega la transformación de cada producto al Resource y agrega los filtros al JSON.
        return $this->paginated($products, RecursoProducto::class, [
            'filters' => [
                'categories' => $options['categories']->map(fn ($category): array => [
                    'id' => (int) $category->id,
                    'name' => $category->nombre,
                    'count' => (int) $facets['categories']->get($category->id, 0),
                ])->values(),
                'brands' => $options['brands']->map(fn (string $brand): array => [
                    'name' => $brand,
                    'count' => (int) $facets['brands']->get($brand, 0),
                ])->values(),
                'attributes' => $options['attributes']->map(function ($attribute) use ($facets): array {
                    $counts = collect($facets['attributes'])->firstWhere('id', $attribute->id);

                    return [
                        'id' => (int) $attribute->id,
                        'name' => $attribute->nombre,
                        'values' => $attribute->valores->map(function ($value) use ($counts): array {
                            $count = collect($counts['values'] ?? [])->firstWhere('id', $value->id);

                            return ['id' => (int) $value->id, 'name' => $value->valor, 'count' => (int) ($count['count'] ?? 0)];
                        })->values(),
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Recupera y presenta el detalle de la información solicitada.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @param  mixed  $product  Parámetro recibido por la operación.
     * @param  mixed  $catalogService  Parámetro recibido por la operación.
     * @return RecursoProducto Resultado de la operación.
     */
    public function show(Request $request, Producto $product, ServicioCatalogo $catalogService): RecursoDetalleProducto
    {
        // El detalle público solo está disponible para productos activos.
        abort_unless(Producto::query()->active()->whereKey($product->getKey())->exists(), 404);

        return new RecursoDetalleProducto($catalogService->detalle($product, $request->user()));
    }
}
