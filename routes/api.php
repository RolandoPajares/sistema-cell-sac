<?php

use App\Http\Controllers\Api\CatalogoController;
use Illuminate\Support\Facades\Route;

// Agrupa la API v1; estas rutas devuelven los datos que el JavaScript pinta en pantalla.
Route::prefix('v1')->middleware(['web', 'throttle:catalog-api', 'cache.headers:private;no_store'])->name('api.v1.')->group(function (): void {
    /*
     * Punto de entrada del listado JSON del catálogo público.
     * El navegador llega aquí después de que index.js envía GET /api/v1/catalogo.
     */
    // La ruta entrega la solicitud al FormRequest y después al método index del controlador API.
    Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalog.index');
    // El detalle usa el mismo flujo y agrega relaciones, stock y variantes del producto.
    // El detalle carga relaciones ORM y las transforma en la respuesta JSON del producto.
    Route::get('/catalogo/{product}', [CatalogoController::class, 'show'])
        ->whereNumber('product')
        ->name('catalog.show');
});
