@extends('layouts.tienda.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-inicio publicidad-inicio')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Inicio | MD Technology Cell')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
@if($productosDestacados->isNotEmpty())
<dialog class="home-offers-dialog" data-home-offers aria-labelledby="homeOffersTitle">
    <div class="home-offers-content">
        <form method="dialog"><button class="home-offers-close" type="submit" aria-label="Cerrar ofertas"><i class="bi bi-x-lg" aria-hidden="true"></i></button></form>
        <span class="home-offers-kicker"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Oportunidades para ti</span>
        <h2 id="homeOffersTitle">Ofertas destacadas de hoy</h2>
        <p>Descubre equipos disponibles a un precio especial.</p>
        <div class="home-offers-grid">
            @foreach($productosDestacados->take(2) as $producto)
                <a class="home-offers-product" href="{{ route('catalog.show', $producto) }}">
                    @if($producto->url_imagen_principal)
                        <img src="{{ $producto->url_imagen_principal }}" alt="{{ $producto->marca }} {{ $producto->nombre }}" loading="lazy">
                    @else
                        <span class="home-offers-placeholder"><i class="bi bi-phone" aria-hidden="true"></i></span>
                    @endif
                    <span class="home-offers-product-info">
                        <strong>{{ $producto->marca }} {{ $producto->nombre }}</strong>
                        <span><del>S/ {{ number_format($producto->display_original_price, 2) }}</del> <b>S/ {{ number_format((float) $producto->precio_oferta, 2) }}</b></span>
                        <small>Ver equipo <i class="bi bi-arrow-right" aria-hidden="true"></i></small>
                    </span>
                </a>
            @endforeach
        </div>
        <a class="home-offers-all" href="{{ route('catalog.index') }}">Explorar el catálogo <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</dialog>
@endif
<section class="home-hero home-hero-banner">
    <a class="home-hero-banner-link" href="{{ route('catalog.index') }}" aria-label="Ver catálogo de celulares y accesorios">
        <img class="home-hero-banner-image" src="{{ asset('assets/cell-legacy/img/publico/inicio/banners/bannerInicio.webp') }}" alt="Celulares y accesorios de MD Technology Digital Cell">
    </a>
    <div class="home-hero-banner-content">
        <span class="home-hero-banner-kicker">Tecnología original en Bagua</span>
        <h1>Tu próximo celular está  <span>en MD Technology Cell</span></h1>
        <p>Celulares y accesorios originales con atención local y precios para ti.</p>
        <div class="home-hero-banner-actions">
            <a class="btn btn-primary" href="{{ route('catalog.index', $idCategoriaCelulares ? ['categoria' => $idCategoriaCelulares] : []) }}">Ver celulares <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <a class="btn btn-ghost" href="{{ route('catalog.index', $idCategoriaAccesorios ? ['categoria' => $idCategoriaAccesorios] : []) }}"><i class="bi bi-tag" aria-hidden="true"></i> Explorar accesorios</a>
        </div>
    </div>
</section>

<section class="home-assurance" aria-label="Beneficios de compra">
    <div class="container hero-trust">
        <span><i class="bi bi-shield-check" aria-hidden="true"></i><b>Productos originales</b><small>Con garantía</small></span>
        <span><i class="bi bi-truck" aria-hidden="true"></i><b>Envíos en Bagua</b><small>Rápido y seguro</small></span>
        <span><i class="bi bi-headset" aria-hidden="true"></i><b>Asesoría para elegir</b><small>Atención local</small></span>
    </div>
</section>

<section class="brand-strip" aria-label="Marcas disponibles">
    <div class="container brands">
        <div class="brand-pill samsung">SAMSUNG</div>
        <div class="brand-pill apple"><i class="bi bi-apple" aria-hidden="true"></i> Apple</div>
        <div class="brand-pill oppo">oppo</div>
        <div class="brand-pill xiaomi"><b>mi</b> XIAOMI</div>
        <div class="brand-pill honor">HONOR</div>
        <div class="brand-pill jbl">JBL</div>
        <div class="brand-pill beats"><span aria-hidden="true">b</span> Beats</div>
    </div>
</section>

<section class="smart-home-strip">
    <div class="container smart-row">
        <div class="smart-intro">
            <h2>Compra<br>más inteligente</h2>
            <p>Herramientas con IA y filtros avanzados para encontrar exactamente lo que necesitas.</p>
        </div>
        <div class="smart-home-grid">
            <a class="smart-tile smart-purple" href="{{ route('catalog.index') }}"><span><i class="bi bi-search" aria-hidden="true"></i></span><div><b>Busca</b><small>Lo que necesitas</small></div><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            <a class="smart-tile smart-gold" href="{{ route('recommendations') }}"><span><i class="bi bi-scale" aria-hidden="true"></i></span><div><b>Compara</b><small>Las mejores ofertas</small></div><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            <a class="smart-tile smart-blue" href="{{ route('smart.wholesale') }}"><span><i class="bi bi-tag-fill" aria-hidden="true"></i></span><div><b>Ahorra</b><small>En cada compra</small></div><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        </div>
    </div>
</section>

<section class="featured-products">
    <div class="container">
        <div class="section-head home-section-head">
            <div><h2>Los más populares en oferta</h2><p>Ofertas vigentes seleccionadas de todas las categorías.</p></div>
            <a href="{{ route('catalog.index') }}" class="home-view-all">Ver todos los productos <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="product-grid home-product-grid" @if($productosDestacados->isEmpty()) hidden @endif>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
            @foreach($productosDestacados as $producto)
                <article class="product-card home-product-card">
                    <a class="home-product-image-link" href="{{ route('catalog.show', $producto) }}" aria-label="Ver {{ $producto->marca }} {{ $producto->nombre }}">
                        <div class="product-art home-product-art">
                            <span class="badge">{{ $producto->etiqueta ?: 'Oferta' }}</span>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                            @if($producto->url_imagen_principal)
                                <img class="home-product-photo" src="{{ $producto->url_imagen_principal }}" alt="{{ $producto->marca }} {{ $producto->nombre }}" loading="lazy">
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
                            @else
                                <div class="home-product-placeholder" role="img" aria-label="Imagen no disponible"><i class="bi bi-phone" aria-hidden="true"></i><span>{{ $producto->marca }}</span></div>
                            @endif
                        </div>
                    </a>
                    <div class="product-body home-product-body">
                        <div class="product-meta"><span>{{ $producto->marca }}</span><span>{{ $producto->category?->nombre ?: 'Sin categoría' }}</span></div>
                        <h3><a class="home-product-name" href="{{ route('catalog.show', $producto) }}">{{ $producto->nombre }}</a></h3>
                        <div class="home-product-specs">{{ $producto->display_specifications }}</div>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                        @if($producto->display_discount > 0)<div class="home-product-pricing"><del>S/ {{ number_format($producto->display_original_price, 2) }}</del><span>-{{ $producto->display_discount }}%</span></div>@endif
                        <div class="price">S/ {{ number_format((float) $producto->precio_oferta, 2) }}</div>
                        <div class="stock">{{ $producto->existencias_disponibles }} unidades disponibles</div>
                        <div class="home-product-actions" data-product-card>
                            @auth
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                                <form
                                    class="home-product-buy-form"
                                    action="{{ route('cart.add', $producto) }}"
                                    method="post"
                                    data-product-purchase-form
                                    data-cart-async="true"
                                    data-variants='@json($producto->variants->map(fn ($variant): array => ["id" => (int) $variant->id, "label" => $variant->nombre_color ?: "Variante {$variant->id}"])->values())'
                                >
{{-- proteccion CSRF que valida el origen del formulario. --}}
                                    @csrf
                                    <input type="hidden" name="cantidad" value="1">
                                    <button class="btn btn-primary home-product-action" type="submit">
                                        <i class="bi bi-cart3" aria-hidden="true"></i>
                                        Agregar al carrito
                                    </button>
                                </form>
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
                            @else
                                <button class="btn btn-primary home-product-action" type="button" data-cart-add-trigger data-login-url="{{ route('login') }}">
                                    <i class="bi bi-cart3" aria-hidden="true"></i> Agregar al carrito
                                </button>
                                <form action="{{ route('cart.add', $producto) }}" method="post" data-product-purchase-form data-cart-async="true" data-variants='@json($producto->variants->map(fn ($variant): array => ["id" => (int) $variant->id, "label" => $variant->nombre_color ?: "Variante {$variant->id}"])->values())' hidden>
                                    @csrf
                                    <input type="hidden" name="cantidad" value="1">
                                </form>
                            @endauth
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <p class="home-products-empty" @if($productosDestacados->isNotEmpty()) hidden @endif>No hay productos disponibles por el momento.</p>
    </div>
</section>

<section class="home-shortcuts">
    <div class="container shortcut-grid">
        <a href="{{ route('catalog.index') }}"><i class="bi bi-percent" aria-hidden="true"></i><span><b>Ofertas de la semana</b><small>Equipos seleccionados con precios especiales</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        <a href="{{ route('catalog.index') }}"><i class="bi bi-laptop" aria-hidden="true"></i><span><b>Laptops para productividad</b><small>Trabajo, estudio y más</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        <a href="{{ route('catalog.index') }}"><i class="bi bi-phone" aria-hidden="true"></i><span><b>Celulares que te conectan</b><small>Últimos lanzamientos</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        <a href="{{ route('catalog.index') }}"><i class="bi bi-headphones" aria-hidden="true"></i><span><b>Accesorios originales</b><small>Completa tu experiencia</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</section>

@endsection
