<?php

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\Comercio\DetallePedido;
use App\Models\Comercio\Pedido;
use App\Models\Marketing\Campania;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('limita las pestañas logísticas y bloquea ventas y exportación por URL directa', function (): void {
    $usuario = SpanishAccessFixture::user('compras_logistica');
    $organizacion = SpanishAccessFixture::organization();
    $pedido = Pedido::create([
        'empresa_id' => $organizacion['empresa_id'], 'sede_id' => $organizacion['sede_id'],
        'total' => 98765, 'estado' => 'Pendiente', 'creado_en' => now(),
    ]);
    $respuestaLogistica = $this->actingAs($usuario)->get(route('management.reports'))
        ->assertOk()
        ->assertSee('data-report-tab="resumen"', false)
        ->assertSee('data-report-tab="pedidos"', false)
        ->assertSee('data-report-tab="productos"', false)
        ->assertSee('data-report-tab="inventario"', false)
        ->assertDontSee('data-report-tab="ventas"', false)
        ->assertDontSee('data-report-tab="clientes"', false)
        ->assertDontSee('data-report-tab="campanas"', false)
        ->assertDontSee('Ventas totales');
    $documento = new DOMDocument;
    @$documento->loadHTML($respuestaLogistica->getContent());
    $xpath = new DOMXPath($documento);
    expect($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " reportes-page ")]//*[@data-report-panel]')->length)->toBe(4);

    $this->get(route('management.reports', ['vista' => 'pedidos']))
        ->assertOk()->assertSee('Preparación y despacho')->assertSee('Pedido #'.$pedido->id)
        ->assertDontSee('98,765')->assertDontSee('Total comprado');
    $this->get(route('management.reports', ['vista' => 'ventas']))->assertForbidden();
    $this->get(route('management.reports.export'))->assertForbidden();

    DB::table('roles_permisos')->insert([
        'rol_id' => DB::table('roles')->where('codigo', 'compras_logistica')->value('id'),
        'permiso_id' => DB::table('permisos')->where('codigo', 'gestion.reportes.ventas')->value('id'),
        'alcance' => 'sede', 'creado_en' => now(),
    ]);
    $this->get(route('management.reports', ['vista' => 'ventas']))
        ->assertOk()->assertSee('Análisis de ventas');
});

it('mantiene visible el contenido de ventas dentro del reporte para cada alcance autorizado', function (string $rol): void {
    $usuario = SpanishAccessFixture::user($rol);
    $respuesta = $this->actingAs($usuario)
        ->get(route('management.reports', ['vista' => 'ventas']))
        ->assertOk()
        ->assertViewHas('activeReportView', 'ventas');

    $documento = new DOMDocument;
    @$documento->loadHTML($respuesta->getContent());
    $xpath = new DOMXPath($documento);
    $paneles = $xpath->query('//*[@id="report-panel-ventas" and ancestor::*[contains(concat(" ", normalize-space(@class), " "), " reportes-page ")]]');

    expect($paneles->length)->toBe(1);
})->with(['ventas_minoristas', 'administrador']);

it('limita los reportes y el CSV a la sede autorizada y al periodo seleccionado', function (): void {
    $usuario = SpanishAccessFixture::user('marketing');
    $organizacion = SpanishAccessFixture::organization();
    $otraSede = DB::table('sedes')->insertGetId([
        'empresa_id' => $organizacion['empresa_id'],
        'codigo' => 'SEDE-REPORTES',
        'nombre' => 'Sede de control del reporte',
        'activa' => true,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);
    $otraEmpresa = DB::table('empresas')->insertGetId([
        'codigo' => 'EMPRESA-REPORTES',
        'razon_social' => 'Empresa de control del reporte',
        'activo' => false,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);
    $producto = Producto::factory()->create([
        'empresa_id' => $organizacion['empresa_id'],
        'precio' => 10,
        'existencias' => 99,
        'activo' => true,
    ]);
    Producto::factory()->create(['empresa_id' => $otraEmpresa, 'activo' => true]);
    foreach (range(1, 9) as $numero) {
        Campania::create([
            'empresa_id' => $organizacion['empresa_id'],
            'nombre' => "Campaña de prueba {$numero}",
            'titulo' => "Campaña de prueba {$numero}",
            'inicia_en' => now(),
            'finaliza_en' => now()->addDay(),
            'vistas' => 10,
            'clics' => 2,
            'creado_en' => now(),
        ]);
    }
    DB::table('existencias_almacen')->insert([
        'almacen_id' => $organizacion['almacen_id'],
        'empresa_id' => $organizacion['empresa_id'],
        'sede_id' => $organizacion['sede_id'],
        'producto_id' => $producto->id,
        'cantidad_fisica' => 2,
        'cantidad_reservada' => 0,
        'actualizado_en' => now(),
    ]);

    $pedido = Pedido::create([
        'empresa_id' => $organizacion['empresa_id'],
        'sede_id' => $organizacion['sede_id'],
        'total' => 20,
        'estado' => 'Pendiente',
        'creado_en' => now(),
    ]);
    $pedidoOtraSede = Pedido::create([
        'empresa_id' => $organizacion['empresa_id'],
        'sede_id' => $otraSede,
        'total' => 90,
        'estado' => 'Entregado',
        'creado_en' => now(),
    ]);
    $pedidoHistorico = Pedido::create([
        'empresa_id' => $organizacion['empresa_id'],
        'sede_id' => $organizacion['sede_id'],
        'total' => 80,
        'estado' => 'Entregado',
        'creado_en' => now()->subDays(45),
    ]);
    Pedido::create([
        'empresa_id' => $otraEmpresa,
        'total' => 200,
        'estado' => 'Entregado',
        'creado_en' => now(),
    ]);
    foreach ([$pedido, $pedidoOtraSede, $pedidoHistorico] as $registro) {
        DetallePedido::create([
            'pedido_id' => $registro->id,
            'producto_id' => $producto->id,
            'cantidad' => 2,
            'precio_unitario' => 10,
        ]);
    }

    $this->actingAs($usuario)
        ->get(route('management.reports'))
        ->assertOk()
        ->assertDontSee('data-report-tab="ventas"', false)
        ->assertSee('data-report-tab="campanas"', false)
        ->assertViewHas('orders', 1)
        ->assertViewHas('sales', 20.0)
        ->assertViewHas('productsSold', 2)
        ->assertViewHas('activeProducts', 1)
        ->assertViewHas('campaignViews', 90)
        ->assertViewHas('campaignClicks', 18)
        ->assertViewHas('inventoryReport', fn (array $reporte): bool => $reporte['value'] === 20.0);

    $this->get(route('management.reports.export'))->assertForbidden();
    DB::table('roles_permisos')->insert([
        'rol_id' => DB::table('roles')->where('codigo', 'marketing')->value('id'),
        'permiso_id' => DB::table('permisos')->where('codigo', 'gestion.reportes.exportar_pedidos')->value('id'),
        'alcance' => 'sede', 'creado_en' => now(),
    ]);
    $respuesta = $this->get(route('management.reports.export'))->assertOk()->assertStreamed();
    $filas = array_map(static fn (string $fila): array => str_getcsv($fila, escape: ''), explode("\n", trim($respuesta->streamedContent())));
    expect(array_column(array_slice($filas, 1), 0))->toBe([(string) $pedido->id]);

    $this->get(route('management.reports.export', ['format' => 'pdf']))
        ->assertOk()->assertDownload('reporte-pedidos.pdf');
    $this->get(route('management.reports.export', ['format' => 'excel']))
        ->assertOk()->assertDownload('reporte-pedidos.xlsx');

    $historico = $pedidoHistorico->creado_en->toDateString();
    $respuesta = $this->get(route('management.reports.export', ['hasta' => $historico]))
        ->assertOk()
        ->assertStreamed();
    $filas = array_map(static fn (string $fila): array => str_getcsv($fila, escape: ''), explode("\n", trim($respuesta->streamedContent())));
    expect(array_column(array_slice($filas, 1), 0))->toBe([(string) $pedidoHistorico->id]);

    $this->getJson(route('management.reports.export', ['desde' => now()->toDateString(), 'hasta' => $historico]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('hasta');

    $this->actingAs(SpanishAccessFixture::user('administrador'))
        ->get(route('management.reports', ['vista' => 'inventario']))
        ->assertOk()
        ->assertViewHas('orders', 2)
        ->assertViewHas('sales', 110.0)
        ->assertViewHas('activeProducts', 1)
        ->assertViewHas('activeReportView', 'inventario')
        ->assertSee('data-report-tab="inventario"', false);

    $this->get(route('management.reports', ['vista' => 'no-disponible']))
        ->assertOk()
        ->assertViewHas('activeReportView', 'resumen');
});

it('rechaza precios que no caben en el esquema antes de guardar el producto', function (): void {
    $administrador = SpanishAccessFixture::user('administrador');
    $organizacion = SpanishAccessFixture::organization();
    $categoria = Categoria::factory()->create(['empresa_id' => $organizacion['empresa_id']]);

    $this->actingAs($administrador)->postJson(route('management.products.store'), [
        'marca' => 'Marca de prueba',
        'nombre' => 'Precio fuera de capacidad',
        'categoria_id' => $categoria->id,
        'precio' => '100000000.00',
        'precio_original' => '1.123',
        'precio_oferta' => '99999999.999',
    ])->assertUnprocessable()->assertJsonValidationErrors(['precio', 'precio_original', 'precio_oferta']);

    $this->assertDatabaseMissing('productos', ['nombre' => 'Precio fuera de capacidad']);
});

it('revierte la importación completa cuando una fila contiene un precio fuera de rango', function (): void {
    $administrador = SpanishAccessFixture::user('administrador');
    $organizacion = SpanishAccessFixture::organization();
    $categoria = Categoria::factory()->create(['empresa_id' => $organizacion['empresa_id']]);
    $csv = implode("\n", [
        'marca,nombre,categoria_id,precio,precio_original,descuento,precio_oferta,url_imagen,existencias,almacenamiento,color,etiqueta,descripcion,activo,proveedor_id',
        "Marca de prueba,Importación precio válido,{$categoria->id},19.90,,,,,0,,,,,1,",
        "Marca de prueba,Importación precio excesivo,{$categoria->id},100000000.00,,,,,0,,,,,1,",
    ]);

    $this->actingAs($administrador)->postJson(route('management.products.import'), [
        'archivo' => UploadedFile::fake()->createWithContent('productos.csv', $csv),
    ])->assertUnprocessable()->assertJsonValidationErrors('archivo')->assertJsonPath(
        'errors.archivo.0',
        fn (string $error): bool => str_starts_with($error, 'Fila 3:'),
    );

    $this->assertDatabaseMissing('productos', ['nombre' => 'Importación precio válido']);
    $this->assertDatabaseMissing('productos', ['nombre' => 'Importación precio excesivo']);
});

it('valida el límite en bytes antes de crear un usuario con bcrypt', function (): void {
    config(['hashing.driver' => 'bcrypt']);
    $administrador = SpanishAccessFixture::user('administrador');
    $contrasena = 'A1'.str_repeat('é', 36);

    $this->actingAs($administrador)->postJson(route('management.users.store'), [
        'nombre' => 'Usuario de prueba bcrypt',
        'correo' => 'prueba-bcrypt@example.test',
        'rol' => 'cliente_minorista',
        'password' => $contrasena,
        'password_confirmation' => $contrasena,
        'tipo_documento' => 'dni',
        'documento' => '00123456',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');

    $this->assertDatabaseMissing('usuarios', ['correo' => 'prueba-bcrypt@example.test']);
});
