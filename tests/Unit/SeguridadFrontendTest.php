<?php

/**
 * Ejecuta la operación raizFrontendQa definida por la clase SeguridadFrontendTest.
 *
 * @return string Resultado de la operación.
 */
function raizFrontendQa(): string
{
    return dirname(__DIR__, 2);
}

/**
 * Ejecuta la operación contenidoFrontendQa definida por la clase SeguridadFrontendTest.
 *
 * @param  mixed  $ruta  Parámetro recibido por la operación.
 * @return string Resultado de la operación.
 */
function contenidoFrontendQa(string $ruta): string
{
    $contenido = file_get_contents(raizFrontendQa().DIRECTORY_SEPARATOR.$ruta);

    expect($contenido)->toBeString();

    return $contenido;
}

test('el asistente presenta mensajes y productos con texto y valida el origen de los enlaces', function (): void {
    $javascript = contenidoFrontendQa('resources/js/publico/paginas/asistente.js');

    expect($javascript)->toContain('contenido.textContent = texto')
        ->toContain('salida.contenido.textContent = respuesta.mensaje')
        ->toContain('nombre.textContent = producto.nombre')
        ->toContain('url.origin !== window.location.origin')
        ->not->toContain('innerHTML')
        ->not->toContain('insertAdjacentHTML');
});

test('el formulario de ventas escapa el nombre de producto antes de construir HTML dinámico', function (): void {
    $javascript = contenidoFrontendQa('resources/js/gestion/comercial/ventas/index.js');

    expect($javascript)->toContain('const escapeHtml = (value)')
        ->toContain('${escapeHtml(productName)}')
        ->not->toContain('${productName}');
});

test('el preview CSV escapa caracteres HTML antes de insertarlos en la tabla', function (): void {
    $javascript = contenidoFrontendQa('resources/js/gestion/vistas-interactivas.js');

    expect($javascript)->toContain("replaceAll('&', '&amp;')")
        ->toContain("replaceAll('<', '&lt;')")
        ->toContain("replaceAll('>', '&gt;')");
});

test('la descripción de producto usa e() antes de nl2br en salida HTML explícita', function (): void {
    $vista = contenidoFrontendQa('resources/views/publico/catalogo/detalle.blade.php');

    expect($vista)->toContain('nl2br(e($product->descripcion))');
});

test('el cliente HTTP añade CSRF, acepta JSON y rechaza respuestas no exitosas', function (): void {
    $javascript = contenidoFrontendQa('resources/js/nucleo/http.js');

    expect($javascript)->toContain("headers.set('Accept', 'application/json')")
        ->toContain("headers.set('X-CSRF-TOKEN', csrfToken())")
        ->toContain('if (!response.ok)')
        ->toContain('throw Object.assign(new Error(message)')
        ->toContain('status: response.status');
});

test('el JavaScript de la aplicación no usa eval ni document.write', function (): void {
    $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(raizFrontendQa().'/resources/js'));

    foreach ($iterador as $archivo) {
        if (! $archivo->isFile() || $archivo->getExtension() !== 'js') {
            continue;
        }

        $javascript = file_get_contents($archivo->getPathname());
        expect(preg_match('/\\beval\\s*\\(/i', $javascript))->toBe(0, "eval() en {$archivo->getPathname()}");
        expect($javascript)->not->toContain('document.write');
    }
});
