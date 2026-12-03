<?php

namespace App\Http\Controllers\Publico\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compartidos\Catalogo\FiltroCatalogoRequest;
use App\Http\Requests\Publico\Catalogo\GuardarResenaProductoRequest;
use App\Http\Requests\Publico\Catalogo\MenuCatalogoRequest;
use App\Models\Catalogo\FavoritoProducto;
use App\Models\Catalogo\Producto;
use App\Servicios\Compartidos\Catalogo\ServicioCatalogo;
use App\Servicios\Compartidos\Catalogo\ServicioNavegacionCatalogo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Presenta el catálogo público y expone las acciones de favoritos y valoraciones.
 */
class CatalogoController extends Controller
{
    public function menu(MenuCatalogoRequest $request, ServicioNavegacionCatalogo $navigation): JsonResponse
    {
        return response()->json($navigation->menu($request->validated()));
    }

    /**
     * Filtra y pagina el catálogo, agregando disponibilidad y opciones de filtro a la vista.
     *
     * @param  FiltroCatalogoRequest  $request  Filtros validados del catálogo.
     * @param  ServicioCatalogo  $catalogService  Servicio que construye la consulta y disponibilidad.
     * @return View Vista pública con productos paginados y filtros disponibles.
     */
    public function index(FiltroCatalogoRequest $request, ServicioCatalogo $catalogService): View
    {
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $filters = $request->validated();
        $renderServer = $request->query('render') === 'html';
        $selectedCategory = $filters['categoria'] ?? null;
        $selectedBrand = $filters['marca'] ?? null;
        $selectedOrder = $filters['orden'] ?? 'nuevo';
        $baseFilters = collect($filters)->except('page')->all();
        $viewData = [
            'renderServer' => $renderServer,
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

        if (! $renderServer) {
            return view('publico.catalogo.index', [
                ...$viewData,
                'products' => new LengthAwarePaginator([], 0, (int) ($filters['per_page'] ?? 20)),
                'categories' => collect(),
                'brands' => collect(),
                'attributes' => collect(),
                'facetCounts' => ['brands' => collect(), 'attributes' => collect()],
            ]);
        }

        // Prepara en $products la consulta que obtiene o modifica los registros necesarios.
        $products = $catalogService->query($filters)->paginate((int) ($filters['per_page'] ?? 20))->withQueryString();
        $catalogService->agregarDisponibilidad($products->getCollection(), $request->user());

        $products->getCollection()->transform(function (Producto $product): Producto {
            // Guarda en $salePrice el resultado necesario para continuar esta operacion.
            $salePrice = (float) ($product->precio_oferta ?? $product->precio);
            // Guarda en $originalPrice el resultado necesario para continuar esta operacion.
            $originalPrice = (float) ($product->precio_original ?? $product->precio);

            return $product->setAttribute('catalog_sale_price', $salePrice)
                ->setAttribute('catalog_original_price', $originalPrice)
                ->setAttribute('catalog_discount', $originalPrice > $salePrice && $originalPrice > 0
                    ? round((1 - ($salePrice / $originalPrice)) * 100)
                    : 0);
        });

        // Guarda en $filterOptions el resultado necesario para continuar esta operacion.
        $filterOptions = $catalogService->filterOptions();
        $facets = $catalogService->facets($filters, $filterOptions);
        $filterOptions = $catalogService->contextualizarOpciones($filterOptions, $facets, $filters);

        // Devuelve la vista 'publico.catalogo.index' con los datos preparados por este controlador.
        return view('publico.catalogo.index', [
            ...$viewData,
            'products' => $products,
            ...$filterOptions,
            'selectedCategoryName' => $selectedCategory !== null
                ? $filterOptions['categories']->firstWhere('id', (int) $selectedCategory)?->nombre
                : null,
            'facetCounts' => $facets,
        ]);
    }

    /**
     * Carga el detalle de un producto activo con stock, variantes, relacionados y valoraciones.
     *
     * @param  Request  $request  Solicitud que puede identificar al usuario actual.
     * @param  Producto  $product  Producto resuelto por route model binding.
     * @param  ServicioCatalogo  $catalogService  Servicio de disponibilidad y relacionados.
     * @return View Vista pública del detalle y sus indicadores de valoración/favorito.
     *
     * @throws HttpException Si el producto no está activo.
     */
    public function show(Request $request, Producto $product, ServicioCatalogo $catalogService): View
    {
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_unless($product->activo, 404);

        if ($request->query('render') === 'html') {
            return view('publico.catalogo.detalle', [
                ...$catalogService->detalle($product, $request->user()),
                'renderServer' => true,
            ]);
        }

        $shell = new Producto;
        $shell->setAttribute('id', $product->getKey());
        $shell->setRelation('features', $shell->newCollection());
        $shell->setRelation('variants', $shell->newCollection());

        return view('publico.catalogo.detalle', [
            'renderServer' => false,
            'product' => $shell,
            'relatedProducts' => collect(),
            'categoryName' => '',
            'imageItems' => collect(),
            'primaryImage' => null,
            'salePrice' => 0,
            'originalPrice' => 0,
            'discount' => 0,
            'firstVariant' => null,
            'primarySku' => '',
            'productColor' => '',
            'hasStock' => false,
            'stockClass' => 'is-unavailable',
            'stockIcon' => 'bi-x-circle',
            'stockLabel' => '',
            'isAuthenticated' => $request->user() !== null,
            'favoriteIcon' => 'bi-heart',
            'favoriteLabel' => 'Añadir a favoritos',
            'favoriteStatus' => '',
            'reviewMessage' => '',
            'ratingOptions' => collect(range(1, 5))->map(static fn (int $rating): array => [
                'value' => $rating,
                'selected' => false,
            ]),
            'visualType' => 'accesorio',
            'variantData' => collect(),
            'variantOptions' => collect(),
            'averageRating' => 0,
            'reviewCount' => 0,
            'userRating' => 0,
            'isFavorite' => false,
        ]);
    }

    /**
     * Alterna el favorito del usuario autenticado para un producto activo.
     *
     * Busca la relación existente; si existe la elimina y, si no existe, crea
     * una nueva relación antes de devolver el estado resultante.
     *
     * @param  Request  $request  Solicitud del usuario autenticado.
     * @param  Producto  $product  Producto cuyo favorito se alternará.
     * @return JsonResponse Estado booleano del favorito después de la operación.
     *
     * @throws HttpException Si el producto no está activo.
     */
    public function toggleFavorite(Request $request, Producto $product): JsonResponse
    {
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_unless($product->activo, 404);

        // Prepara en $favorite la consulta que obtiene o modifica los registros necesarios.
        $favorite = FavoritoProducto::query()
            ->where('producto_id', $product->getKey())
            ->where('usuario_id', $request->user()->getKey())
            ->first();

        // Comprueba la condicion $favorite antes de ejecutar este bloque.
        if ($favorite) {
            $favorite->delete();
        } else {
            FavoritoProducto::create([
                'producto_id' => $product->getKey(),
                'usuario_id' => $request->user()->getKey(),
            ]);
        }

        // Devuelve al navegador el resultado HTTP producido por la instruccion siguiente.
        return response()->json(['favorito' => ! $favorite]);
    }

    public function storeFavorite(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:productos,id']]);
        $product = Producto::query()->active()->findOrFail($data['product_id']);
        $favorite = FavoritoProducto::query()->firstOrCreate([
            'producto_id' => $product->getKey(),
            'usuario_id' => $request->user()->getKey(),
        ]);

        $response = response()->json(['favorito' => true], $favorite->wasRecentlyCreated ? 201 : 200);
        if ($favorite->wasRecentlyCreated) {
            $response->headers->set('Location', route('api.v1.me.favorites.show', $product));
        }

        return $response;
    }

    public function showFavorite(Request $request, Producto $product): JsonResponse
    {
        abort_unless($product->activo, 404);
        $exists = FavoritoProducto::query()->where('producto_id', $product->getKey())
            ->where('usuario_id', $request->user()->getKey())->exists();
        abort_unless($exists, 404);

        return response()->json(['favorito' => true]);
    }

    public function destroyFavorite(Request $request, Producto $product): Response
    {
        abort_unless($product->activo, 404);
        FavoritoProducto::query()->where('producto_id', $product->getKey())
            ->where('usuario_id', $request->user()->getKey())->delete();

        return response()->noContent();
    }

    /**
     * Crea o actualiza la valoración del usuario para un producto activo.
     *
     * @param  GuardarResenaProductoRequest  $request  Valoración validada del usuario autenticado.
     * @param  Producto  $product  Producto cuya valoración se guarda.
     * @return JsonResponse Valoración guardada, promedio y cantidad recalculados.
     *
     * @throws HttpException Si el producto no está activo.
     */
    public function storeReview(GuardarResenaProductoRequest $request, Producto $product): JsonResponse
    {
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_unless($product->activo, 404);

        // Guarda en $review el resultado necesario para continuar esta operacion.
        $attributes = $request->validated();
        if ($request->routeIs('api.v1.me.reviews.update')) {
            $attributes['comentario'] = $attributes['comentario'] ?? null;
        }
        $review = $product->reviews()->updateOrCreate(
            ['usuario_id' => $request->user()->getKey()],
            $attributes,
        );

        $statistics = DB::table('productos_resenas')->where('producto_id', $product->getKey())
            ->selectRaw('COUNT(*) AS cantidad, AVG(valoracion) AS promedio')->first();

        // Devuelve al navegador el resultado HTTP producido por la instruccion siguiente.
        $created = $request->routeIs('api.v1.me.reviews.update') && $review->wasRecentlyCreated;
        $response = response()->json([
            'valoracion' => (int) $review->valoracion,
            'promedio' => round((float) ($statistics->promedio ?? 0), 1),
            'cantidad' => (int) ($statistics->cantidad ?? 0),
        ], $created ? 201 : 200);
        if ($created) {
            $response->headers->set('Location', route('api.v1.me.reviews.update', $product));
        }

        return $response;
    }
}
