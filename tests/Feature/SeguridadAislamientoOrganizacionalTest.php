<?php

use App\Models\Comercio\Pedido;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('excludes an owned record from another organization from scoped reads', function (): void {
    $organization = SpanishAccessFixture::organization();
    $foreignCompanyId = DB::table('empresas')->insertGetId([
        'codigo' => 'EXTERNA',
        'razon_social' => 'Empresa externa sintética',
        'activo' => false,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);
    $foreignSiteId = DB::table('sedes')->insertGetId([
        'empresa_id' => $foreignCompanyId,
        'codigo' => 'EXTERNA',
        'nombre' => 'Sede externa sintética',
        'activa' => true,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);
    $user = SpanishAccessFixture::user('cliente_minorista');
    $visibleOrder = Pedido::create([
        'usuario_id' => $user->getKey(),
        'empresa_id' => $organization['empresa_id'],
        'sede_id' => $organization['sede_id'],
        'total' => 10,
        'subtotal' => 10,
        'descuento' => 0,
        'estado' => 'Pendiente',
        'creado_en' => now(),
    ]);
    $foreignOrder = Pedido::create([
        'usuario_id' => $user->getKey(),
        'empresa_id' => $foreignCompanyId,
        'sede_id' => $foreignSiteId,
        'total' => 20,
        'subtotal' => 20,
        'descuento' => 0,
        'estado' => 'Pendiente',
        'creado_en' => now(),
    ]);

    $authorization = app(ServicioAutorizacion::class);

    expect($authorization->scopeRecordsFor(
        Pedido::query(),
        $user,
        'gestion.pedidos.consultar',
        'usuario_id',
    )->pluck('id')->all())->toBe([$visibleOrder->getKey()])
        ->and($authorization->allowsRecord(
            $user,
            'gestion.pedidos.consultar',
            (int) $foreignOrder->empresa_id,
            (int) $foreignOrder->sede_id,
            (int) $foreignOrder->usuario_id,
        ))->toBeFalse();
});
