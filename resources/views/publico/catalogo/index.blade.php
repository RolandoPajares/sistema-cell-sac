@extends('layouts.tienda.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-catalog')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Catálogo | MD Technology Cell')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
<section class="catalog-page" data-render-mode="{{ $renderServer ? 'html' : 'api' }}" data-catalog-api-url="{{ route('api.v1.catalog.index') }}" data-cart-url-template="{{ route('cart.add', ['product' => '__PRODUCT__']) }}" data-authenticated="{{ auth()->check() ? '1' : '0' }}" data-login-url="{{ route('login') }}">
    @unless($renderServer)
    <noscript>
        <meta http-equiv="refresh" content="0;url={{ route('catalog.index', array_merge(request()->query(), ['render' => 'html'])) }}">
        <p><a href="{{ route('catalog.index', array_merge(request()->query(), ['render' => 'html'])) }}">Ver el catálogo sin JavaScript</a></p>
    </noscript>
    @endunless
    <div class="catalog-reference-hero">
        <div class="container catalog-reference-hero__inner">
            <div><span class="eyebrow">TECHNOLOGY CELL</span><h1>Encuentra tu próximo <span>celular ideal</span></h1><p>Las mejores marcas, precios vigentes y garantía real.</p><a class="btn btn-primary" href="#productos">Explorar catálogo <i class="bi bi-arrow-right"></i></a></div>
        </div>
    </div>
    <div class="container">
        <nav class="catalog-breadcrumbs" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">›</span><span aria-current="page">Catálogo</span>
        </nav>

        <div class="catalog-layout">
            <div class="catalog-mobile-actions">
                <button type="button" class="catalog-mobile-filter-button btn btn-ghost" data-catalog-filter-toggle aria-controls="catalog-filters" aria-expanded="false" hidden>
                    <i class="bi bi-sliders" aria-hidden="true"></i> Filtros
                </button>
                <a class="catalog-assistant-link btn btn-ghost" href="{{ route('assistant') }}">
                    <i class="bi bi-stars" aria-hidden="true"></i> Asistente IA
                </a>
            </div>
            <aside id="catalog-filters" class="catalog-sidebar" aria-label="Filtros del catálogo">
                <section class="catalog-filter-section">
                    <h2>Categorías</h2>
                    <nav class="catalog-filter-list" aria-label="Categorías">
                        <a class="{{ $selectedCategory ? '' : 'is-active' }}" href="{{ route('catalog.index', array_merge(collect($baseFilters)->except('categoria')->all(), $renderServer ? ['render' => 'html'] : [])) }}">Todas las categorías</a>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                        @foreach($categories as $category)
                        <a class="{{ (string) $selectedCategory === (string) $category->id ? 'is-active' : '' }}" href="{{ route('catalog.index', array_merge($baseFilters, ['categoria' => $category->id], $renderServer ? ['render' => 'html'] : [])) }}">{{ $category->nombre }}</a>
                        @endforeach
                    </nav>
                </section>

                <form class="catalog-facet-form" method="get" action="{{ route('catalog.index') }}" data-catalog-filters>
                    @if($renderServer)<input type="hidden" name="render" value="html">@endif
                    <input type="hidden" name="q" value="{{ $query }}">
                    <input type="hidden" name="categoria" value="{{ $selectedCategory }}">
                    <input type="hidden" name="min" value="{{ request('min') }}">
                    <input type="hidden" name="max" value="{{ request('max') }}">
                    <input type="hidden" name="orden" value="{{ $selectedOrder }}">
                    <section class="catalog-filter-section">
                        <h2>Marca</h2>
                        <div class="catalog-filter-list" aria-label="Marcas">
                            @foreach($brands as $brand)
                            <label class="catalog-check-option">
                                <input type="checkbox" name="marca[]" value="{{ $brand }}" @checked(in_array($brand, $selectedBrands, true))>
                                <span>{{ $brand }}</span><small>{{ $facetCounts['brands'][$brand] ?? 0 }}</small>
                            </label>
                            @endforeach
                        </div>
                    </section>
                    @foreach($attributes as $attribute)
                    <details class="catalog-filter-section catalog-filter-attribute" open>
                        <summary>{{ $attribute->nombre }}</summary>
                        <div class="catalog-filter-list" aria-label="{{ $attribute->nombre }}">
                            @foreach($attribute->valores as $value)
                            @php($attributeFacet = $facetCounts['attributes']->firstWhere('id', $attribute->id))
                            @php($valueFacet = collect($attributeFacet['values'] ?? [])->firstWhere('id', $value->id))
                            <label class="catalog-check-option">
                                <input type="checkbox" name="atributos[{{ $attribute->id }}][]" value="{{ $value->id }}" @checked(in_array((string) $value->id, array_map('strval', (array) ($filters['atributos'][$attribute->id] ?? [])), true))>
                                <span>{{ $value->valor }}</span><small>{{ $valueFacet['count'] ?? 0 }}</small>
                            </label>
                            @endforeach
                        </div>
                    </details>
                    @endforeach
                    <button class="btn btn-primary w-100" type="submit">Aplicar filtros</button>
                    <a class="btn btn-ghost w-100" href="{{ route('catalog.index', $renderServer ? ['render' => 'html'] : []) }}">Limpiar todo</a>
                </form>

{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                <form class="catalog-price-filter" method="get" action="{{ route('catalog.index') }}">
                    @if($renderServer)<input type="hidden" name="render" value="html">@endif
                    <h2>Rango de precio</h2>
                    <input type="hidden" name="q" value="{{ $query }}">
                    @foreach($selectedBrands as $brand)
                    <input type="hidden" name="marca[]" value="{{ $brand }}">
                    @endforeach
                    <input
                        type="hidden"
                        name="categoria"
                        value="{{ $selectedCategory }}">
                    <input
                        type="hidden"
                        name="orden"
                        value="{{ request('orden') }}">
                    @foreach((array) ($filters['atributos'] ?? []) as $attributeId => $valueIds)
                        @foreach((array) $valueIds as $valueId)
                        <input type="hidden" name="atributos[{{ $attributeId }}][]" value="{{ $valueId }}">
                        @endforeach
                    @endforeach
                    <label for="catalog-min-price">Mínimo</label>
                    <input
                        class="input"
                        id="catalog-min-price"
                        name="min"
                        type="number"
                        min="0"
                        step="0.01"
                        value="{{ request('min') }}">
                    <label for="catalog-max-price">Máximo</label>
                    <input
                        class="input"
                        id="catalog-max-price"
                        name="max"
                        type="number"
                        min="0"
                        step="0.01"
                        value="{{ request('max') }}">
                    <button class="btn btn-ghost" type="submit">Aplicar</button>
                </form>
            </aside>

            <div class="catalog-content" id="productos">
                <div class="catalog-toolbar">
                    <div class="catalog-heading">
                        <h1>{{ $selectedCategory ? $categories->firstWhere('id', (int) $selectedCategory)?->nombre : 'Catálogo' }}</h1>
                        <p>Encuentra el celular ideal para ti.</p>
                    </div>

                 
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                    <form id="catalog-search-form" class="catalog-search" method="get" action="{{ route('catalog.index') }}" role="search">
                        @if($renderServer)<input type="hidden" name="render" value="html">@endif
                        @foreach($selectedBrands as $brand)
                        <input type="hidden" name="marca[]" value="{{ $brand }}">
                        @endforeach
                        <input type="hidden" name="categoria" value="{{ $selectedCategory }}">
                        <input type="hidden" name="min" value="{{ request('min') }}">
                        <input type="hidden" name="max" value="{{ request('max') }}">
                        @foreach((array) ($filters['atributos'] ?? []) as $attributeId => $valueIds)
                            @foreach((array) $valueIds as $valueId)
                            <input type="hidden" name="atributos[{{ $attributeId }}][]" value="{{ $valueId }}">
                            @endforeach
                        @endforeach
                        <label class="visually-hidden" for="catalog-search-input">Buscar productos</label>
                        
                        
                        <input class="input" id="catalog-search-input" name="q"
                            value="{{ $query }}"
                            placeholder="Buscar celulares, marcas o modelos...">
                        <button class="btn btn-primary" type="submit" aria-label="Buscar">
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </button>
                        
                        
                        <label class="visually-hidden" for="catalog-sort">Ordenar por</label>
                        <select id="catalog-sort" name="orden" data-catalog-sort>
                            <option value="nuevo" @selected(request('orden')==='nuevo' )>Más recientes</option>
                            <option value="precio_asc" @selected(request('orden')==='precio_asc' )>Menor precio</option>
                            <option value="precio_desc" @selected(request('orden')==='precio_desc' )>Mayor precio</option>
                            <option value="nombre" @selected(request('orden')==='nombre' )>Nombre</option>
                        </select>
                    </form>
                </div>

                
                <div class="product-grid catalog-product-grid">
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                    @forelse($products as $product)
                    <article class="product-card catalog-product-card">
                        <a class="catalog-product-image-link" href="{{ route('catalog.show', $product) }}" aria-label="Ver {{ $product->marca }} {{ $product->nombre }}">
                        <div class="product-art catalog-product-art">
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                            @if($product->etiqueta || $product->catalog_discount > 0)<span class="badge">{{ $product->etiqueta ?: 'Oferta' }}</span>@endif
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                            @if($product->url_imagen_principal)<img class="catalog-product-photo" src="{{ $product->url_imagen_principal }}" alt="{{ $product->marca }} {{ $product->nombre }}" loading="lazy">@else<div class="catalog-accessory-shape" role="img" aria-label="Imagen no disponible"><i class="bi bi-box-seam"></i></div>@endif
                        </div>
                        </a>
                        <div class="product-body catalog-product-body">
                            <div class="catalog-product-meta"><span>{{ $product->marca }}</span><span>{{ $product->category?->nombre ?: $product->categoria }}</span></div>
                            <h2><a class="catalog-product-name" href="{{ route('catalog.show', $product) }}">{{ $product->nombre }}</a></h2>
                            <div class="catalog-product-specs">{{ trim(($product->almacenamiento ? $product->almacenamiento.' · ' : '').\Illuminate\Support\Str::limit(strip_tags((string) $product->descripcion), 38)) }}</div>
                            <div class="catalog-product-pricing">@if($product->catalog_discount > 0)<div><del>S/ {{ number_format($product->catalog_original_price, 2) }}</del><span>-{{ $product->catalog_discount }}%</span></div>@endif</div>
                            <p class="price catalog-product-sale-price">S/ {{ number_format($product->catalog_sale_price, 2) }}</p>
                            <div class="stock catalog-product-stock">{{ $product->existencias_disponibles > 0 ? $product->existencias_disponibles.' unidades disponibles' : 'Agotado' }}</div>
                            <div class="catalog-product-actions" data-product-card>
                                @auth
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                                    <form action="{{ route('cart.add', $product) }}" method="post" data-product-purchase-form data-cart-async="true" data-variants='@json($product->variants->map(fn ($variant): array => ["id" => (int) $variant->id, "label" => $variant->nombre_color ?: "Variante {$variant->id}"])->values())'>
{{-- proteccion CSRF que valida el origen del formulario. --}}
                                        @csrf
                                        <input type="hidden" name="cantidad" value="1">
                                        <button class="btn btn-primary catalog-buy-button" type="submit" @disabled($product->existencias_disponibles <= 0)>
                                            <i class="bi bi-cart3" aria-hidden="true"></i>
                                            {{ $product->existencias_disponibles > 0 ? 'Agregar al carrito' : 'Agotado' }}
                                        </button>
                                    </form>
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
                                @else
                                    <button class="btn btn-primary catalog-buy-button" type="button" data-cart-add-trigger data-login-url="{{ route('login') }}" data-login-label="Iniciar sesión" @disabled($product->existencias_disponibles <= 0)>
                                        <i class="bi bi-cart3" aria-hidden="true"></i>
                                        {{ $product->existencias_disponibles > 0 ? 'Agregar al carrito' : 'Agotado' }}
                                    </button>
                                    <form action="{{ route('cart.add', $product) }}" method="post" data-product-purchase-form data-cart-async="true" data-variants='@json($product->variants->map(fn ($variant): array => ["id" => (int) $variant->id, "label" => $variant->nombre_color ?: "Variante {$variant->id}"])->values())' hidden>
                                        @csrf
                                        <input type="hidden" name="cantidad" value="1">
                                    </form>
                                @endauth
                            </div>
                        </div>
                    </article>
                    @empty
                    @if($renderServer)
                    <div class="empty panel catalog-empty">No encontramos productos con esos filtros.</div>
                    @endif
                    @endforelse
                </div>
                <p class="catalog-async-status alert" role="status" aria-live="polite" @if($renderServer) hidden @endif>{{ $renderServer ? '' : 'Cargando productos…' }}</p>
                <div class="pagination">
                    {{ $products->onEachSide(1)->links('publico.catalogo.paginacion') }}
                </div>
            </div>
        </div>
    </div>
    <template id="catalog-product-template">
        <article class="product-card catalog-product-card">
            <a class="catalog-product-image-link"><div class="product-art catalog-product-art"><span class="badge" hidden></span><img class="catalog-product-photo" loading="lazy" hidden><div class="catalog-accessory-shape" role="img" aria-label="Imagen no disponible" hidden><i class="bi bi-box-seam"></i></div></div></a>
            <div class="product-body catalog-product-body">
                <div class="catalog-product-meta"><span></span><span></span></div>
                <h2><a class="catalog-product-name"></a></h2>
                <div class="catalog-product-specs"></div>
                <div class="catalog-product-pricing"><div hidden><del></del><span></span></div></div>
                <p class="price catalog-product-sale-price"></p>
                <div class="stock catalog-product-stock"></div>
                <div class="catalog-product-actions" data-product-card>
                    <form method="post" data-product-purchase-form data-cart-async="true">@csrf<input type="hidden" name="cantidad" value="1"><button class="btn btn-primary catalog-buy-button" type="submit"><i class="bi bi-cart3" aria-hidden="true"></i> <span></span></button></form>
                </div>
            </div>
        </article>
    </template>
</section>
@endsection

@push('scripts')
    @vite('resources/js/publico/catalogo/index.js')
@endpush
