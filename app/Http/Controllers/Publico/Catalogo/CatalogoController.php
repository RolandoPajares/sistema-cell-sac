<?php

namespace App\Http\Controllers\Publico\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compartidos\Catalogo\FiltroCatalogoRequest;
use App\Http\Requests\Publico\Catalogo\GuardarFavoritoProductoRequest;
use App\Http\Requests\Publico\Catalogo\GuardarResenaProductoRequest;
use App\Http\Requests\Publico\Catalogo\MenuCatalogoRequest;
use App\Models\Catalogo\Producto;
use App\Models\User;
use App\Servicios\Compartidos\Catalogo\ServicioCatalogo;
use App\Servicios\Compartidos\Catalogo\ServicioFavoritosCatalogo;
use App\Servicios\Compartidos\Catalogo\ServicioNavegacionCatalogo;
use App\Servicios\Compartidos\Catalogo\ServicioResenasCatalogo;
use App\Servicios\SEO\ServicioMetadatosSeo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CatalogoController extends Controller
{
    public function menu(MenuCatalogoRequest $request, ServicioNavegacionCatalogo $navigation): JsonResponse
    {
        // El servicio arma el menú y este método únicamente lo serializa como JSON.
        return response()->json($navigation->menu($request->validated()));
    }

    /**
     * Devuelve el shell de presentación del catálogo.
     *
     * @param  FiltroCatalogoRequest  $request  Filtros validados del catálogo.
     * @return View Shell público que delega los datos del catálogo al cliente mediante JSON.
     */
    public function index(FiltroCatalogoRequest $request, ServicioCatalogo $catalogService, ServicioMetadatosSeo $seo): View
    {
        // Esta vista entrega el shell; el listado real llega después desde la API con Fetch.
        $filters = $request->validated();
        $products = $catalogService
            ->query($filters)
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();
        $catalogService->agregarDisponibilidad($products->getCollection(), $request->user());
        $options = $catalogService->filterOptions();
        $facets = $catalogService->facets($filters, $options);
        $options = $catalogService->contextualizarOpciones($options, $facets, $filters);
        $selectedCategory = $filters['categoria'] ?? null;
        $selectedBrand = $filters['marca'] ?? null;
        $selectedOrder = $filters['orden'] ?? 'nuevo';
        $baseFilters = collect($filters)->except('page')->all();
        $viewData = [
            'filters' => $filters,
            'query' => (string) ($filters['q'] ?? ''),
            'baseFilters' => $baseFilters,
            'baseFiltersWithoutCategory' => collect($baseFilters)->except('categoria')->all(),
            'baseFiltersWithoutBrand' => collect($baseFilters)->except('marca')->all(),
            'selectedCategory' => $selectedCategory,
            'selectedBrand' => $selectedBrand,
            'selectedBrands' => is_array($selectedBrand) ? $selectedBrand : ($selectedBrand ? [$selectedBrand] : []),
            'selectedOrder' => $selectedOrder,
            'minimumPrice' => $filters['min'] ?? null,
            'maximumPrice' => $filters['max'] ?? null,
            'canAddToCart' => $request->user() !== null,
        ];

        return view('publico.catalogo.index', [
            ...$viewData,
            'metadata' => $seo->paraPagina(
                'Catálogo | Technology Cell',
                'Explora celulares y accesorios disponibles en Technology Cell.',
                route('catalog.index'),
            ),
            'structuredData' => $seo->datosEstructuradosPagina(route('catalog.index'), 'Catálogo', 'CollectionPage'),
            'categories' => $options['categories'],
            'brands' => $options['brands'],
            'attributes' => $options['attributes'],
            'facetCounts' => ['brands' => $facets['brands'], 'attributes' => $facets['attributes']],
            'products' => $products,
        ]);
    }

    /**
     * Devuelve el shell del detalle de un producto activo.
     *
     * El detalle completo, stock, variantes, relacionados y valoraciones se obtienen
     * exclusivamente desde el endpoint JSON versionado.
     *
     * @param  Request  $request  Solicitud que puede identificar al usuario actual.
     * @param  Producto  $product  Producto resuelto por route model binding.
     * @return View Shell público del detalle.
     *
     * @throws HttpException Si el producto no está activo.
     */
    public function show(Request $request, Producto $product, ServicioCatalogo $catalogService, ServicioMetadatosSeo $seo): View
    {
        abort_unless($product->activo, 404);

        $details = $catalogService->detalle($product, $request->user());
        $canonical = route('catalog.show', $product);
        $metadata = $seo->paraProducto($details['product'], $canonical);

        return view('publico.catalogo.detalle', [
            ...$details,
            'metadata' => $metadata,
            'structuredData' => $seo->datosEstructuradosProducto($details['product'], $canonical),
        ]);
    }

    /** Alterna el favorito del usuario autenticado para un producto activo. */
    public function toggleFavorite(Request $request, Producto $product, ServicioFavoritosCatalogo $favoritos): JsonResponse
    {
        $this->validarProductoActivo($product);

        // El servicio modifica el ORM y el controlador devuelve únicamente el estado resultante.
        return response()->json(['favorito' => $favoritos->alternar($product, $this->usuarioAutenticado($request))]);
    }

    public function storeFavorite(GuardarFavoritoProductoRequest $request, ServicioFavoritosCatalogo $favoritos): JsonResponse
    {
        $producto = Producto::query()->active()->findOrFail($request->integer('product_id'));
        $this->validarProductoActivo($producto);
        $creado = $favoritos->guardar($producto, $this->usuarioAutenticado($request));

        $response = response()->json(['favorito' => true], $creado ? 201 : 200);
        if ($creado) {
            $response->headers->set('Location', route('api.v1.me.favorites.show', $producto));
        }

        return $response;
    }

    public function showFavorite(Request $request, Producto $product, ServicioFavoritosCatalogo $favoritos): JsonResponse
    {
        $this->validarProductoActivo($product);
        abort_unless($favoritos->existe($product, $this->usuarioAutenticado($request)), 404);

        return response()->json(['favorito' => true]);
    }

    public function destroyFavorite(Request $request, Producto $product, ServicioFavoritosCatalogo $favoritos): Response
    {
        $this->validarProductoActivo($product);
        $favoritos->eliminar($product, $this->usuarioAutenticado($request));

        return response()->noContent();
    }

    /** Crea o actualiza la valoración del usuario para un producto activo. */
    public function storeReview(GuardarResenaProductoRequest $request, Producto $product, ServicioResenasCatalogo $resenas): JsonResponse
    {
        $this->validarProductoActivo($product);
        // El servicio guarda la reseña y recalcula las estadísticas para el cliente.
        $resultado = $resenas->guardar(
            $product,
            $this->usuarioAutenticado($request),
            $request->validated(),
            $request->routeIs('api.v1.me.reviews.update'),
        );
        $creado = $request->routeIs('api.v1.me.reviews.update') && $resultado['resena']->wasRecentlyCreated;
        $response = response()->json([
            'valoracion' => (int) $resultado['resena']->valoracion,
            'promedio' => $resultado['promedio'],
            'cantidad' => $resultado['cantidad'],
        ], $creado ? 201 : 200);
        if ($creado) {
            $response->headers->set('Location', route('api.v1.me.reviews.update', $product));
        }

        return $response;
    }

    private function validarProductoActivo(Producto $producto): void
    {
        abort_unless($producto->activo, 404);
    }

    private function usuarioAutenticado(Request $request): User
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        return $usuario;
    }
}
