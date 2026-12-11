@extends('layouts.panel.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Gestión de productos')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-productos')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
<section
    class="productos-page"
    data-product-page
    data-product-edit-id="{{ (int) ($idProductoEditar ?? 0) }}"
    data-variant-manager-product-id="{{ (int) session('open_variant_manager') }}"
    data-variant-editor-id="{{ (int) session('abrir_editor_variante') }}"
    data-has-errors="{{ $errors->any() ? '1' : '0' }}"
    data-product-error-modal-id="{{ (int) old('producto_modal_id') }}"
    data-variant-error-modal-id="{{ (int) old('variante_modal_id') }}"
    data-open-product-modal="{{ session('open_product_modal') ? '1' : '0' }}">
    <header class="productos-hero">
        <div>
            <span class="productos-eyebrow">Administración</span>
            <h1>Gestión de productos <span aria-hidden="true">📦</span></h1>
            <p>Administra el catálogo, stock, precios y estado de tus productos.</p>
        </div>
        <div class="productos-actions">
            <button class="productos-primary-button" type="button" data-open-product-create>
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                Registrar nuevo producto
            </button>
            <button class="productos-filter-reset" type="button" data-open-product-import>
                <i class="bi bi-upload" aria-hidden="true"></i>
                Importar Excel
            </button>
            <details class="productos-export-menu">
                <summary><i class="bi bi-upload" aria-hidden="true"></i><span>Exportar</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                <div class="productos-export-options">
                    <a href="{{ route('management.products.export', array_merge(['format' => 'pdf'], $exportParameters)) }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Exportar PDF<small>Documento imprimible</small></span></a>
                    <a href="{{ route('management.products.export', array_merge(['format' => 'excel'], $exportParameters)) }}"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i><span>Exportar Excel<small>Archivo compatible .xls</small></span></a>
                    <a href="{{ route('management.products.export', array_merge(['format' => 'csv'], $exportParameters)) }}"><i class="bi bi-filetype-csv" aria-hidden="true"></i><span>Exportar CSV<small>Datos delimitados</small></span></a>
                </div>
            </details>
        </div>
    </header>

    <div class="productos-kpi-grid">
        <article class="productos-kpi productos-kpi--green">
            <span class="productos-kpi-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
            <div><small>Productos activos</small><strong>{{ number_format($activeProducts) }}</strong>@if ($productsTrendPercent !== null)<span class="productos-kpi-trend {{ $productsTrendPercent >= 0 ? 'is-positive' : 'is-negative' }}"><i class="bi bi-arrow-{{ $productsTrendPercent >= 0 ? 'up' : 'down' }}" aria-hidden="true"></i> {{ number_format(abs($productsTrendPercent), 1) }}% <em>vs. mes anterior</em></span>@else<span class="productos-kpi-trend">Sin periodo anterior</span>@endif</div>
        </article>
        <article class="productos-kpi productos-kpi--red">
            <span class="productos-kpi-icon"><i class="bi bi-box" aria-hidden="true"></i></span>
            <div><small>Sin stock</small><strong>{{ number_format($outOfStock) }}</strong><span class="productos-kpi-trend {{ $outOfStock > 0 ? 'is-negative' : 'is-positive' }}"><i class="bi bi-{{ $outOfStock > 0 ? 'arrow-up' : 'check-circle' }}" aria-hidden="true"></i> {{ $outOfStock > 0 ? 'Reponer inventario' : 'Inventario saludable' }}</span></div>
        </article>
        <article class="productos-kpi productos-kpi--purple">
            <span class="productos-kpi-icon"><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
            <div><small>Categorías</small><strong>{{ number_format($categoryCount) }}</strong><span class="productos-kpi-trend">Sin cambios</span></div>
        </article>
        <article class="productos-kpi productos-kpi--blue">
            <span class="productos-kpi-icon"><i class="bi bi-coin" aria-hidden="true"></i></span>
            <div><small>Valor inventario</small><strong>S/ {{ number_format($inventoryValue, 2) }}</strong><span class="productos-kpi-trend is-positive"><i class="bi bi-arrow-up" aria-hidden="true"></i> Valor actual</span></div>
        </article>
    </div>

{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
    <form class="productos-filters" id="lista-productos" method="get" action="{{ route('management.products') }}">
        <label class="productos-search"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Buscar producto</span><input type="search" name="buscar" value="{{ $filters['buscar'] ?? '' }}" placeholder="Buscar producto, SKU o marca..."></label>
        <label><span class="visually-hidden">Filtrar por categoría</span><select name="categoria">
                <option value="">Todas las categorías</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(($filters['categoria'] ?? null)===$category->id)>{{ $category->nombre }}</option>@endforeach
            </select></label>
        <label><span class="visually-hidden">Filtrar por existencias</span><select name="stock">
                <option value="">Todas las existencias</option>
                <option value="con_stock" @selected(($filters['stock'] ?? null)==='con_stock' )>Con existencias</option>
                <option value="sin_stock" @selected(($filters['stock'] ?? null)==='sin_stock' )>Sin existencias</option>
            </select></label>
        <label><span class="visually-hidden">Filtrar por estado</span><select name="estado">
                <option value="">Todos los estados</option>
                <option value="activo" @selected(($filters['estado'] ?? null)==='activo' )>Activos</option>
                <option value="inactivo" @selected(($filters['estado'] ?? null)==='inactivo' )>Inactivos</option>
            </select></label>
        <button class="productos-filter-reset" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Aplicar filtros</button>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
        @if (($filters['buscar'] ?? null) || ($filters['categoria'] ?? null) || ($filters['stock'] ?? null) || ($filters['estado'] ?? null) || ($filters['oferta'] ?? false))
        <a class="productos-filter-clear" href="{{ route('management.products') }}">Limpiar filtros</a>
        @endif
    </form>

    <div class="productos-layout">
        <section class="productos-list-card">
            <header class="productos-card-header">
                <div class="productos-card-title"><i class="bi bi-box-seam" aria-hidden="true"></i>
                    <div>
                        <h2>Listado de productos</h2>
                        <p>Mostrando {{ $products->firstItem() ?? 0 }} - {{ $products->lastItem() ?? 0 }} de {{ $products->total() }} productos</p>
                    </div>
                </div>
                <label class="productos-sort"><span>Ordenar por:</span><select aria-label="Orden de productos">
                        <option>Más recientes</option>
                    </select></label>
            </header>
            <div class="productos-table-wrap">
                <table class="productos-table">
                    <thead>
                        <tr>
                            <th><span class="productos-checkbox" aria-hidden="true"></span></th>
                            <th>Imagen</th>
                            <th>Producto</th>
                            <th>SKU</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                        @forelse ($products as $product)
                        
                                <tr>
                                <td><span class="productos-checkbox" aria-hidden="true"></span></td>
                                <td>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                                    @if ($productPresentation[$product->id]['image'])<img class="productos-image" src="{{ $productPresentation[$product->id]['image'] }}" alt="{{ $product->nombre }}">@else<span class="productos-image productos-image--placeholder"><i class="bi bi-phone" aria-hidden="true"></i></span>@endif
                                </td>
                                <td class="productos-name"><strong>{{ $product->nombre }}</strong><small>{{ $product->marca }} {{ $product->nombre }} · {{ $product->category?->nombre ?: 'Sin categoría' }}</small></td>
                                <td class="productos-sku">{{ $productPresentation[$product->id]['sku'] }}</td>
                                <td><span class="productos-category">{{ $product->category?->nombre ?: 'Sin categoría' }}</span></td>
                                <td><strong class="productos-price">S/ {{ number_format((float) $product->effective_price, 2) }}</strong></td>
                                <td><span class="productos-stock productos-stock--{{ $productPresentation[$product->id]['stock_class'] }}">{{ number_format($productPresentation[$product->id]['stock']) }}</span></td>
                                <td><span class="productos-status productos-status--{{ $productPresentation[$product->id]['status_class'] }}">{{ $productPresentation[$product->id]['status'] }}</span></td>
                                <td class="productos-actions-cell">
                                    <button class="productos-action" type="button" title="Ver producto" aria-label="Ver {{ $product->nombre }}" data-open-product-view data-product-view-dialog="ver-producto-{{ $product->id }}"><i class="bi bi-eye" aria-hidden="true"></i></button>
                                    <button class="productos-action" type="button" title="Editar producto" aria-label="Editar {{ $product->nombre }}" data-open-product-edit data-product-dialog="editar-producto-{{ $product->id }}"><i class="bi bi-pencil" aria-hidden="true"></i></button>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                                    @if ($product->activo)<form method="post" action="{{ route('management.products.deactivate', $product) }}">@csrf @method('DELETE')<button class="productos-action productos-action--danger" type="submit" title="Desactivar producto" aria-label="Desactivar {{ $product->nombre }}" data-confirm="¿Desactivar este producto? La operación real existente recibirá la confirmación."><i class="bi bi-trash3" aria-hidden="true"></i></button></form>@endif
                                </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="productos-empty"><i class="bi bi-inbox" aria-hidden="true"></i>@if (!($filters['buscar'] || $filters['categoria'] || $filters['stock'] || $filters['estado'] || $filters['oferta']))<strong>No hay productos registrados.</strong><span>Registra el primer producto para comenzar el catálogo.</span>@else<strong>No hay productos que coincidan con los filtros.</strong><span>Prueba con otros criterios de búsqueda.</span>@endif</td>
                                </tr>
                                @endforelse
                    </tbody>
                </table>
            </div>
            <footer class="productos-pagination">
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                <form class="productos-per-page-form" method="get" action="{{ route('management.products') }}">
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                    @foreach (request()->except(['page', 'por_pagina']) as $key => $value)
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                    @if (is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                    @endforeach
                    <label for="productos-por-pagina">Mostrar</label>
                    <select id="productos-por-pagina" name="por_pagina" onchange="this.form.submit()" aria-label="Productos por página">
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                        @foreach ([8, 10, 20, 50] as $option)
                        <option value="{{ $option }}" @selected(($filters['por_pagina'] ?? 8)===$option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <span>productos por página</span>
                </form>
                {{ $products->onEachSide(1)->links() }}
            </footer>
        </section>

    </div>

    <div class="productos-below-table">
        <section class="productos-side-card productos-quick-card">
            <header class="productos-card-header">
                <div class="productos-card-title"><i class="bi bi-grid-3x3-gap-fill" aria-hidden="true"></i>
                    <div>
                        <h2>Accesos rápidos</h2>
                    </div>
                </div>
            </header>
            <div class="productos-quick-grid">
                <button type="button" data-open-product-create><span><i class="bi bi-plus-circle" aria-hidden="true"></i></span><b>Registrar<br>producto</b></button>
                <a href="#lista-productos"><span><i class="bi bi-search" aria-hidden="true"></i></span><b>Buscar<br>productos</b></a>
                <a href="{{ route('management.categories') }}"><span><i class="bi bi-diagram-3" aria-hidden="true"></i></span><b>Gestionar<br>categorías</b></a>
                <a href="{{ route('management.inventory') }}"><span><i class="bi bi-box-seam" aria-hidden="true"></i></span><b>Ajuste de<br>inventario</b></a>
                <a href="{{ route('management.products.export', array_merge(['format' => 'excel'], $exportParameters)) }}"><span><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i></span><b>Exportar<br>Excel</b></a>
                <a href="{{ route('management.products.export', array_merge(['format' => 'csv'], $exportParameters)) }}"><span><i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i></span><b>Exportar<br>catálogo</b></a>
            </div>
        </section>

        <section class="productos-side-card productos-advice-card">
            <header class="productos-card-header">
                <div class="productos-card-title"><i class="bi bi-lightbulb-fill" aria-hidden="true"></i>
                    <div>
                        <h2>Consejos de inventario</h2>
                    </div>
                </div><a href="{{ route('management.inventory') }}">Ver todos</a>
            </header>
            <div class="productos-advice-list">
                <a href="{{ route('management.inventory') }}"><span class="productos-advice-icon is-danger"><i class="bi bi-box" aria-hidden="true"></i></span><span><b>{{ number_format($outOfStock) }} productos sin stock</b><small>Revisa y repone el inventario.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <a href="{{ route('management.products', ['stock' => 'con_stock']) }}"><span class="productos-advice-icon is-warning"><i class="bi bi-box-seam" aria-hidden="true"></i></span><span><b>{{ number_format($productsWithStock) }} productos con existencias</b><small>Saldo físico mayor que cero.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <a href="{{ route('management.reports') }}"><span class="productos-advice-icon is-success"><i class="bi bi-currency-dollar" aria-hidden="true"></i></span><span><b>Valor total del inventario</b><small>S/ {{ number_format($inventoryValue, 2) }} en productos activos.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <a href="{{ route('management.products', ['oferta' => 1]) }}"><span class="productos-advice-icon is-purple"><i class="bi bi-percent" aria-hidden="true"></i></span><span><b>{{ number_format($offerCount) }} productos en oferta</b><small>Precio de oferta menor al precio actual.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            </div>
        </section>
    </div>
</section>

<dialog class="productos-dialog" id="nuevo-producto" aria-labelledby="producto-crear-titulo">
    <div class="productos-dialog-card">
        <header class="productos-dialog-header">
            <div class="productos-dialog-title">
                <span class="productos-dialog-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                <div>
                    <h2 id="producto-crear-titulo">Registrar nuevo producto</h2>
                    <p>Completa los datos del producto.</p>
                </div>
            </div>
            <button type="button" class="productos-dialog-close" data-close-product-create aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </header>
{{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
        @include('gestion.inventario-logistica.productos.registrar', ['categories' => $categories, 'brands' => $brands, 'suppliers' => $suppliers])
    </div>
</dialog>

<dialog class="productos-dialog" id="importar-productos" aria-labelledby="productos-importar-titulo">
    <div class="productos-dialog-card">
        <header class="productos-import-header"><div class="productos-import-brand"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i></div><div><h2 id="productos-importar-titulo">Importar productos desde Excel</h2><p>Carga masiva de productos de forma rápida y segura.</p></div><button type="button" class="productos-dialog-close" data-close-product-import aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button></header>
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
        <form class="productos-import-form" method="post" action="{{ route('management.products.import') }}" enctype="multipart/form-data">
{{-- proteccion CSRF que valida el origen del formulario. --}}
            @csrf
            <section class="productos-import-step"><div class="productos-import-step-heading"><span><i class="bi bi-download" aria-hidden="true"></i></span><div><h3>1. Descarga la plantilla</h3><p>Utiliza la plantilla oficial con la estructura correcta y los campos compatibles con el sistema.</p></div></div><a href="{{ route('management.products.import_template') }}" class="productos-import-template"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i><span><strong>Descargar plantilla de productos.xlsx</strong><small>Estructura oficial del sistema</small></span><i class="bi bi-download" aria-hidden="true"></i></a></section>
            <section class="productos-import-step"><div class="productos-import-step-heading"><span><i class="bi bi-upload" aria-hidden="true"></i></span><div><h3>2. Sube tu archivo</h3><p>Selecciona el archivo completado (formato .xlsx o .csv).</p></div></div><label class="productos-import-drop"><input type="file" name="archivo" accept=".xlsx,.csv,.txt,text/csv" required><i class="bi bi-file-earmark-excel" aria-hidden="true"></i><strong>Arrastra y suelta tu archivo aquí</strong><em>o</em><span><i class="bi bi-folder2-open" aria-hidden="true"></i> Seleccionar archivo</span><small data-product-import-file-name>Ningún archivo seleccionado</small></label><div class="productos-import-meta"><span><i class="bi bi-file-earmark" aria-hidden="true"></i> Formatos permitidos: .xlsx, .csv</span><span><i class="bi bi-database" aria-hidden="true"></i> Tamaño máximo: 50 MB</span><strong><i class="bi bi-layers" aria-hidden="true"></i> Máximo: 10,000 productos</strong></div></section>
{{-- mensaje de validacion para el campo que contiene errores. --}}
            @error('archivo')<small class="form-error">{{ $message }}</small>@enderror
            <p class="productos-import-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Se validarán marcas, categorías, proveedores y formatos antes de importar.</p>
            <footer class="productos-import-footer"><button class="productos-create-cancel" type="button" data-close-product-import>Cancelar</button><button class="productos-create-submit" type="submit"><i class="bi bi-upload" aria-hidden="true"></i> Importar productos</button></footer>
        </form>
    </div>
</dialog>


{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
@foreach ($products as $product)
<dialog class="productos-dialog productos-edit-dialog" id="editar-producto-{{ $product->id }}" aria-labelledby="producto-editar-titulo-{{ $product->id }}">
    <div class="productos-dialog-card">
        <header class="productos-dialog-header">
            <div class="productos-dialog-title">
                <span class="productos-dialog-icon"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                <div>
                    <h2 id="producto-editar-titulo-{{ $product->id }}">Editar producto</h2>
                    <p>Actualiza la información de {{ $product->nombre }}.</p>
                </div>
            </div>
            <button type="button" class="productos-dialog-close" data-close-product-edit aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </header>
{{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
        @include('gestion.inventario-logistica.productos.editar', ['product' => $product, 'categories' => $categories, 'brands' => $brands, 'suppliers' => $suppliers])
    </div>
</dialog>
@endforeach

{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
@foreach ($products as $product)
    
    <dialog class="productos-dialog productos-view-dialog" id="ver-producto-{{ $product->id }}" aria-labelledby="producto-detalle-titulo-{{ $product->id }}">
        <div class="productos-dialog-card">
            <header class="productos-dialog-header">
                <div class="productos-dialog-title"><span class="productos-dialog-icon"><i class="bi bi-eye" aria-hidden="true"></i></span>
                    <div>
                        <h2 id="producto-detalle-titulo-{{ $product->id }}">Información del producto</h2>
                        <p>Consulta el detalle registrado en Administración.</p>
                    </div>
                </div>
                <button type="button" class="productos-dialog-close" data-close-product-view aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </header>
            <div class="productos-view-body">
                <div class="productos-view-identity">
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                    @if ($productPresentation[$product->id]['image'])<img class="productos-view-image" src="{{ $productPresentation[$product->id]['image'] }}" alt="{{ $product->nombre }}">@else<span class="productos-view-image productos-image--placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i></span>@endif
                    <div><span class="productos-eyebrow">{{ $product->marca }}</span>
                        <h3>{{ $product->nombre }}</h3>
                        <p>{{ $product->category?->nombre ?: 'Sin categoría' }} · {{ $productPresentation[$product->id]['sku'] }}</p>
                    </div>
                </div>
                <div class="productos-view-stats">
                    <div><small>Precio de venta</small><strong>S/ {{ number_format((float) $product->effective_price, 2) }}</strong></div>
                    <div><small>Stock actual</small><strong>{{ number_format($productPresentation[$product->id]['stock']) }} unidades</strong></div>
                    <div><small>Estado</small><span class="productos-status productos-status--{{ $productPresentation[$product->id]['status_class'] }}">{{ $productPresentation[$product->id]['status'] }}</span></div>
                    <div><small>Proveedor</small><strong>{{ $product->suppliers->first()?->nombre ?: 'Sin proveedor' }}</strong></div>
                </div>
                <section class="productos-view-description"><small>Descripción</small>
                    <p>{{ $product->descripcion ?: 'Sin descripción registrada.' }}</p>
                </section>
            </div>
            <footer class="productos-create-footer productos-view-footer"><button class="productos-create-cancel" type="button" data-close-product-view>Cerrar</button><button class="productos-create-submit" type="button" data-open-product-variants data-product-variants-dialog="variantes-producto-{{ $product->id }}"><i class="bi bi-tags" aria-hidden="true"></i> Variantes</button><button class="productos-create-submit" type="button" data-open-product-edit data-product-dialog="editar-producto-{{ $product->id }}"><i class="bi bi-pencil" aria-hidden="true"></i> Editar producto</button></footer>
        </div>
    </dialog>
    @endforeach

{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
    @foreach ($products as $product)
    <dialog class="productos-dialog productos-variants-dialog" id="variantes-producto-{{ $product->id }}" aria-labelledby="variantes-titulo-{{ $product->id }}">
        <div class="productos-dialog-card">
            <header class="productos-dialog-header">
                <div class="productos-dialog-title"><span class="productos-dialog-icon"><i class="bi bi-tags" aria-hidden="true"></i></span>
                    <div>
                        <h2 id="variantes-titulo-{{ $product->id }}">Variantes de {{ $product->nombre }}</h2>
                        <p>Registra SKU y códigos reales para cada presentación.</p>
                    </div>
                </div>
                <button type="button" class="productos-dialog-close" data-close-product-variants aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </header>

{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
            <form class="productos-create-form" method="post" action="{{ route('management.products.variants.store', $product) }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                @csrf
                <input type="hidden" name="producto_modal_id" value="{{ $product->id }}">
                <div class="productos-create-fields">
                    <label class="productos-create-field"><span>Color o presentación <b>*</b></span><input class="productos-create-input" name="nombre_color" value="{{ old('nombre_color', 'Único') }}" maxlength="100" required></label>
                    <label class="productos-create-field"><span>SKU</span><input class="productos-create-input" name="codigo_sku" value="{{ old('codigo_sku') }}" maxlength="80"></label>
                    <label class="productos-create-field"><span>Código de barras</span><input class="productos-create-input" name="codigo_barras" value="{{ old('codigo_barras') }}" maxlength="80"></label>
                    <label class="productos-create-field"><span>Código de color</span><input class="productos-create-input" name="codigo_color" value="{{ old('codigo_color') }}" maxlength="20"></label>
                    <label class="productos-create-field productos-create-field--status"><span>Control de serie / IMEI</span><span><input type="hidden" name="controla_serie" value="0"><input type="checkbox" name="controla_serie" value="1" @checked(old('controla_serie', false))> Exigir serie o IMEI</span></label>
                </div>
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('nombre_color')<small class="form-error">{{ $message }}</small>@enderror
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('codigo_sku')<small class="form-error">{{ $message }}</small>@enderror
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('codigo_barras')<small class="form-error">{{ $message }}</small>@enderror
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('controla_serie')<small class="form-error">{{ $message }}</small>@enderror
                <footer class="productos-create-footer"><span></span><button class="productos-create-submit" type="submit"><i class="bi bi-plus-lg" aria-hidden="true"></i> Registrar variante</button></footer>
            </form>

            <div class="productos-table-wrap">
                <table class="productos-table">
                    <thead>
                        <tr>
                            <th>Presentación</th>
                            <th>SKU</th>
                            <th>Código de barras</th>
                            <th>Existencia física</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                        @forelse ($product->variants as $variante)
                        <tr>
                            <td class="productos-name"><strong>{{ $variante->nombre_color }}</strong><small>{{ $variante->codigo_color ?: 'Sin código de color' }}</small></td>
                            <td class="productos-sku">{{ $variante->codigo_sku ?: 'Sin SKU registrado' }}</td>
                            <td class="productos-sku">{{ $variante->codigo_barras ?: 'Sin código registrado' }}</td>
                            <td><span class="productos-stock productos-stock--{{ (float) $variante->existencias_alcance > 0 ? 'success' : 'danger' }}">{{ number_format((float) $variante->existencias_alcance) }}</span><small>{{ number_format((float) $variante->existencias_reservadas_alcance) }} reservadas</small></td>
                            <td><span class="productos-status productos-status--{{ $variante->estado === 'activo' ? 'success' : 'muted' }}">{{ $variante->estado === 'activo' ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="productos-actions-cell">
                                <button class="productos-action" type="button" data-open-variant-edit="editar-variante-{{ $variante->id }}" title="Editar variante" aria-label="Editar {{ $variante->nombre_color }}"><i class="bi bi-pencil" aria-hidden="true"></i></button>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                                @if ($variante->estado === 'activo')
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                                <form method="post" action="{{ route('management.products.variants.deactivate', ['product' => $product, 'variante' => $variante]) }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                                    @csrf
{{-- metodo HTTP que permite simular PUT, PATCH o DELETE desde el formulario. --}}
                                    @method('DELETE')
                                    <button class="productos-action productos-action--danger" type="submit" data-confirm="¿Desactivar esta variante? Sus existencias e historial se conservarán." title="Desactivar variante" aria-label="Desactivar {{ $variante->nombre_color }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="productos-empty"><i class="bi bi-tags" aria-hidden="true"></i><strong>No hay variantes registradas.</strong><span>Registra la primera presentación del producto arriba.</span></td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </dialog>

{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
    @foreach ($product->variants as $variante)
    <dialog class="productos-dialog productos-variant-edit-dialog" id="editar-variante-{{ $variante->id }}" aria-labelledby="editar-variante-titulo-{{ $variante->id }}">
        <div class="productos-dialog-card">
            <header class="productos-dialog-header">
                <div class="productos-dialog-title"><span class="productos-dialog-icon"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                    <div>
                        <h2 id="editar-variante-titulo-{{ $variante->id }}">Editar variante</h2>
                        <p>{{ $product->nombre }} · {{ $variante->nombre_color }}</p>
                    </div>
                </div><button type="button" class="productos-dialog-close" data-close-variant-edit aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </header>
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
            <form class="productos-create-form" method="post" action="{{ route('management.products.variants.update', ['product' => $product, 'variante' => $variante]) }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                @csrf
{{-- metodo HTTP que permite simular PUT, PATCH o DELETE desde el formulario. --}}
                @method('PUT')
                <input type="hidden" name="producto_modal_id" value="{{ $product->id }}">
                <input type="hidden" name="variante_modal_id" value="{{ $variante->id }}">
                <div class="productos-create-fields">
                    <label class="productos-create-field"><span>Color o presentación <b>*</b></span><input class="productos-create-input" name="nombre_color" value="{{ old('nombre_color', $variante->nombre_color) }}" maxlength="100" required></label>
                    <label class="productos-create-field"><span>SKU</span><input class="productos-create-input" name="codigo_sku" value="{{ old('codigo_sku', $variante->codigo_sku) }}" maxlength="80"></label>
                    <label class="productos-create-field"><span>Código de barras</span><input class="productos-create-input" name="codigo_barras" value="{{ old('codigo_barras', $variante->codigo_barras) }}" maxlength="80"></label>
                    <label class="productos-create-field"><span>Código de color</span><input class="productos-create-input" name="codigo_color" value="{{ old('codigo_color', $variante->codigo_color) }}" maxlength="20"></label>
                    <label class="productos-create-field productos-create-field--status"><span>Control de serie / IMEI</span><span><input type="hidden" name="controla_serie" value="0"><input type="checkbox" name="controla_serie" value="1" @checked((bool) old('controla_serie', $variante->controla_serie))> Exigir serie o IMEI</span></label>
                    <label class="productos-create-field productos-create-field--status"><span>Estado</span><select class="productos-create-input" name="estado">
                            <option value="activo" @selected(old('estado', $variante->estado) === 'activo')>Activa</option>
                            <option value="inactivo" @selected(old('estado', $variante->estado) === 'inactivo')>Inactiva</option>
                        </select></label>
                </div>
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('nombre_color')<small class="form-error">{{ $message }}</small>@enderror
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('codigo_sku')<small class="form-error">{{ $message }}</small>@enderror
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('codigo_barras')<small class="form-error">{{ $message }}</small>@enderror
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('controla_serie')<small class="form-error">{{ $message }}</small>@enderror
                <footer class="productos-create-footer"><button class="productos-create-cancel" type="button" data-close-variant-edit>Cancelar</button><button class="productos-create-submit" type="submit"><i class="bi bi-save" aria-hidden="true"></i> Guardar cambios</button></footer>
            </form>

{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
            <form class="productos-create-form" method="post" enctype="multipart/form-data" action="{{ route('management.products.variants.images.store', ['product' => $product, 'variante' => $variante]) }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                @csrf
                <input type="hidden" name="producto_modal_id" value="{{ $product->id }}">
                <input type="hidden" name="variante_modal_id" value="{{ $variante->id }}">
                <div class="productos-create-fields">
                    <label class="productos-create-field productos-create-field--wide"><span>Imagen de la variante <b>*</b></span><input class="productos-create-input" type="file" name="imagen" accept="image/jpeg,image/png,image/webp" required></label>
                    <label class="productos-create-field productos-create-field--compact"><span>Imagen principal</span><span><input type="checkbox" name="imagen_principal" value="1" @checked(old('imagen_principal', $variante->images->isEmpty()))> Usar como principal</span></label>
                </div>
{{-- mensaje de validacion para el campo que contiene errores. --}}
                @error('imagen')<small class="form-error">{{ $message }}</small>@enderror
                <footer class="productos-create-footer"><span></span><button class="productos-create-submit" type="submit"><i class="bi bi-upload" aria-hidden="true"></i> Cargar imagen</button></footer>
            </form>

            <div class="productos-table-wrap">
                <table class="productos-table">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Orden</th>
                            <th>Uso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                        @forelse ($variante->images as $imagen)
                        <tr>
                            <td>@if ($productPresentation[$product->id]['images'][$imagen->id] ?? null)<img class="productos-image" src="{{ $productPresentation[$product->id]['images'][$imagen->id] }}" alt="Imagen de {{ $variante->nombre_color }}">@else<span class="productos-image productos-image--placeholder"><i class="bi bi-image" aria-hidden="true"></i></span>@endif</td>
                            <td>{{ $imagen->orden }}</td>
                            <td><span class="productos-status productos-status--{{ $imagen->imagen_principal ? 'success' : 'muted' }}">{{ $imagen->imagen_principal ? 'Principal' : 'Secundaria' }}</span></td>
                            <td class="productos-actions-cell">
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                                <form method="post" action="{{ route('management.products.variants.images.delete', ['product' => $product, 'variante' => $variante, 'imagen' => $imagen->id]) }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                                    @csrf
{{-- metodo HTTP que permite simular PUT, PATCH o DELETE desde el formulario. --}}
                                    @method('DELETE')
                                    <input type="hidden" name="producto_modal_id" value="{{ $product->id }}">
                                    <input type="hidden" name="variante_modal_id" value="{{ $variante->id }}">
                                    <button class="productos-action productos-action--danger" type="submit" data-confirm="¿Eliminar esta imagen de la variante?" title="Eliminar imagen" aria-label="Eliminar imagen de {{ $variante->nombre_color }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="productos-empty"><i class="bi bi-image" aria-hidden="true"></i><strong>No hay imágenes para esta variante.</strong><span>Carga la primera imagen para el catálogo.</span></td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </dialog>
    @endforeach
    @endforeach
    @endsection

    @vite('resources/js/gestion/inventario-logistica/productos/listar.js')
