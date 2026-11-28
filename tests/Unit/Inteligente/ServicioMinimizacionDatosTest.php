<?php

use App\Servicios\Inteligente\ServicioMinimizacionDatos;
use Tests\TestCase;

uses(TestCase::class);

it('excluye secretos y datos no autorizados del contexto público', function (): void {
    $resultado = app(ServicioMinimizacionDatos::class)->publico([
        'nombre' => 'Producto de prueba', 'precio' => 100, 'password' => 'no enviar', 'dni' => '00000000',
    ]);

    expect($resultado)->toBe(['nombre' => 'Producto de prueba', 'precio' => 100]);
});
