@extends('layouts.tienda.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Portal mayorista')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-mayorista')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
    <section class="mayorista-hero">
        <div class="container mayorista-hero-grid">
            <div class="mayorista-copy">
                <span class="eyebrow">Portal mayorista · Empresas que impulsan el futuro</span>
                <h1>Haz crecer tu negocio con <em>MD Technology Cell</em></h1>
                <p>Consulta precios para empresas y solicita una cotización con los productos y cantidades que necesitas.</p>
                <div class="hero-actions">
                    @if ($rutaCotizacion)
                        <a class="btn btn-primary" href="{{ $rutaCotizacion }}">Solicitar cotización <i class="bi bi-arrow-right"></i></a>
                    @endif
                    <a class="btn btn-ghost" href="#catalogo-b2b"><i class="bi bi-grid"></i> Ver catálogo mayorista</a>
                </div>
                <div class="mayorista-beneficios">
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                    @foreach ($benefits as $benefit)
                        <span><i class="bi {{ $benefit['icon'] }}"></i>{{ $benefit['label'] }}</span>
                    @endforeach
                </div>
            </div>
            <div class="mayorista-ilustracion">
                <span>Tu aliado mayorista<br>en tecnología</span>
                <div class="cajas-mayorista"><i class="bi bi-box-seam"></i><i class="bi bi-laptop"></i><i class="bi bi-phone"></i><i class="bi bi-earbuds"></i></div>
                <ul>
                    <li><i class="bi bi-graph-up-arrow"></i> Más negocios, más posibilidades</li>
                    <li><i class="bi bi-building-check"></i> Equipamos empresas</li>
                    <li><i class="bi bi-tags"></i> Precios especiales</li>
                    <li><i class="bi bi-headset"></i> Asesoría dedicada</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="container marcas-mayorista">
        <b>Las mejores marcas<br>para tu negocio</b>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
        @foreach (['SAMSUNG', 'Apple', 'oppo', 'XIAOMI', 'HONOR', 'JBL', 'Beats'] as $brand)
            <span>{{ $brand }}</span>
        @endforeach
    </section>

    <section class="container mayorista-cuerpo">
        <div class="mayorista-principal">
            <header class="section-head">
                <div><span class="eyebrow">Herramientas B2B</span><h2>Potencia tu negocio</h2></div>
            </header>
            <div class="herramientas-b2b">
                <a href="{{ route('recommendations') }}"><i class="bi bi-lightbulb"></i><b>SmartMatch B2B</b><small>Encuentra el mix ideal para tu negocio.</small></a>
                <a href="{{ route('assistant') }}"><i class="bi bi-robot"></i><b>MD Assistant B2B</b><small>Asesoría especializada en compras empresariales.</small></a>
                @if ($rutaCotizacion)
                    <a href="{{ $rutaCotizacion }}"><i class="bi bi-file-earmark-text"></i><b>Cotizaciones</b><small>Registra y consulta tus solicitudes.</small></a>
                @endif
            </div>

            <header class="section-head" id="catalogo-b2b">
                <div><span class="eyebrow">Cotización para empresas</span><h2>Productos destacados para mayoristas</h2></div>
                <a href="{{ route('catalog.index') }}">Ver todo el catálogo <i class="bi bi-arrow-right"></i></a>
            </header>
            <div class="productos-mayorista">
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                @forelse ($products as $product)
                    <article>
                        <span>Consulta disponibilidad</span>
                        <img class="mayorista-product-photo" src="{{ $product->url_imagen_principal ?: asset('assets/cell-legacy/img/marca/logo.webp') }}" alt="{{ $product->marca }} {{ $product->nombre }}" loading="lazy">
                        <small>{{ $product->marca }}</small>
                        <h3>{{ $product->nombre }}</h3>
                        <p>Precio unitario para cotizar <b>S/ {{ number_format((float) $preciosCotizacion->get($product->id), 2) }}</b></p>
                        <a href="{{ route('catalog.show', $product) }}">Ver producto</a>
                    </article>
                @empty
                    <p>{{ $rutaCotizacion ? 'No hay celulares activos en tu catálogo mayorista.' : 'Tu cuenta requiere un perfil mayorista activo asociado a una empresa.' }}</p>
                @endforelse
            </div>
        </div>

        <aside class="cotizacion-rapida" id="solicitar-cotizacion">
            <h2>Solicita tu cotización mayorista</h2>
            @if ($rutaCotizacion)
                <p>Selecciona tus productos y guarda la solicitud. La tienda revisará la disponibilidad y las condiciones de compra.</p>
                <a class="btn btn-primary" href="{{ $rutaCotizacion }}">Ir a cotizaciones <i class="bi bi-arrow-right"></i></a>
            @else
                <p>{{ $requiereHabilitacion ? 'Tu perfil mayorista está pendiente de habilitación. La tienda revisará tus datos para activar el acceso.' : 'Comunícate con la tienda para revisar el estado de tu perfil mayorista.' }}</p>
                <a class="btn btn-primary" href="{{ route('pages.contact') }}">Contactar a la tienda</a>
            @endif
            <a class="asesor-b2b" href="{{ route('assistant') }}"><i class="bi bi-people"></i><span><b>Un equipo dedicado a tu crecimiento</b>Asesoría, mejores condiciones y soporte continuo.</span></a>
        </aside>
    </section>
@endsection
