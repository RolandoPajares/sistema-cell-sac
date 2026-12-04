<?php

use App\Http\Controllers\Api\CatalogoController;
use Illuminate\Support\Facades\Route;

// Agrupa la API v1; estas rutas devuelven los datos que el JavaScript pinta en pantalla.
Route::prefix('v1')->middleware(['web', 'throttle:catalog-api', 'cache.headers:private;no_store'])->name('api.v1.')->group(function (): void {
    // El listado llega al controlador API, pasa por el request y termina en un Resource JSON.
    // El listado pasa por Request, ServicioCatalogo y Resource antes de llegar al navegador.
    Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalog.index');
    // El detalle usa el mismo flujo y agrega relaciones, stock y variantes del producto.
    // El detalle carga relaciones ORM y las transforma en la respuesta JSON del producto.
    Route::get('/catalogo/{product}', [CatalogoController::class, 'show'])
        ->whereNumber('product')
        ->name('catalog.show');
});
