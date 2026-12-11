<?php

use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\User;
use Database\Seeders\RbacInicialSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\SpanishAccessFixture;

it('renders the authorized sections of each operational dashboard', function (string $role, string $title, array $expected, array $forbidden): void {
    $user = SpanishAccessFixture::user($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('paneles.dashboard-operativo')
        ->assertSee($title)
        ->assertDontSee('Unidades en carrito')
        ->assertViewHas('secciones', function (array $secciones) use ($expected, $forbidden): bool {
            $titles = collect($secciones)->pluck('title');

            foreach ($expected as $name) {
                expect($titles->all())->toContain($name);
            }
            foreach ($forbidden as $name) {
                expect($titles->all())->not->toContain($name);
            }

            return true;
        });
})->with([
    ['marketing', 'Resumen de marketing', ['Campañas', 'Cupones'], ['Compras', 'Ventas']],
    ['compras_logistica', 'Resumen de compras e inventario', ['Compras', 'Inventario por almacén', 'Movimientos de inventario', 'Proveedores'], ['Ventas', 'Cotizaciones']],
    ['ventas_mayoristas', 'Resumen comercial mayorista', ['Cotizaciones', 'Pedidos', 'Productos'], ['Compras', 'Campañas']],
    ['ventas_minoristas', 'Resumen comercial minorista', ['Ventas', 'Pedidos', 'Inventario por almacén'], ['Compras', 'Campañas']],
]);

it('preserves the account dashboard for customer roles', function (string $role): void {
    $user = SpanishAccessFixture::user($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('paneles.dashboard')
        ->assertViewHas('dashboardKind', 'account');
})->with([
    'cliente_mayorista',
    'cliente_minorista',
]);

it('changes operational sections when an existing permission is granted or revoked', function (): void {
    $user = SpanishAccessFixture::user('compras_logistica');
    $roleId = DB::table('roles')->where('codigo', 'compras_logistica')->value('id');
    $permissionId = DB::table('permisos')->where('codigo', 'gestion.ventas.consultar')->value('id');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('secciones', fn (array $secciones): bool => ! collect($secciones)->contains('title', 'Ventas'));

    DB::table('roles_permisos')->insertOrIgnore([
        'rol_id' => $roleId, 'permiso_id' => $permissionId, 'alcance' => 'sede', 'creado_en' => now(),
    ]);

    $this->get(route('dashboard'))->assertOk()
        ->assertViewHas('secciones', fn (array $secciones): bool => collect($secciones)->contains('title', 'Ventas'));

    DB::table('roles_permisos')->where('rol_id', $roleId)->where('permiso_id', $permissionId)->delete();

    $this->get(route('dashboard'))->assertOk()
        ->assertViewHas('secciones', fn (array $secciones): bool => ! collect($secciones)->contains('title', 'Ventas'));
});

it('places the operational dashboard link before the module groups', function (): void {
    $user = SpanishAccessFixture::user('compras_logistica');
    DB::table('roles_menus')->insertOrIgnore([
        'rol_id' => DB::table('roles')->where('codigo', 'compras_logistica')->value('id'),
        'menu_id' => DB::table('menus')->where('codigo', 'administrador.sidebar')->value('id'),
        'creado_en' => now(),
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['admin-menu-desplegable__dashboard', 'admin-menu-desplegable__group']);
});

it('combines authorized sections when a user has two operational roles', function (): void {
    $user = SpanishAccessFixture::user('compras_logistica');
    SpanishAccessFixture::assign($user, 'marketing');

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSee('Resumen de tu operación')
        ->assertViewHas('secciones', function (array $secciones): bool {
            $titles = collect($secciones)->pluck('title');

            return $titles->contains('Compras') && $titles->contains('Campañas');
        });
});

it('counts only purchases from the assigned site on the logistics dashboard', function (): void {
    $user = SpanishAccessFixture::user('compras_logistica');
    $scope = SpanishAccessFixture::organization();
    $otherSiteId = DB::table('sedes')->insertGetId([
        'empresa_id' => $scope['empresa_id'], 'codigo' => 'OTRA-SEDE', 'nombre' => 'Otra sede',
        'activa' => true, 'creado_en' => now(), 'actualizado_en' => now(),
    ]);
    $supplierId = DB::table('proveedores')->insertGetId([
        'empresa_id' => $scope['empresa_id'], 'nombre' => 'Proveedor de prueba', 'ruc' => '20111111111',
        'correo' => 'proveedor-panel@example.test', 'activo' => true, 'creado_en' => now(),
    ]);
    foreach ([$scope['sede_id'], $otherSiteId] as $siteId) {
        DB::table('compras')->insert([
            'empresa_id' => $scope['empresa_id'], 'sede_id' => $siteId, 'proveedor_id' => $supplierId,
            'total' => 100, 'estado' => 'Pendiente', 'fecha_compra' => now()->toDateString(),
            'activo' => true, 'creado_en' => now(),
        ]);
    }

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertViewHas('secciones', function (array $secciones): bool {
            $compras = collect($secciones)->firstWhere('title', 'Compras');

            return $compras['metrics'][0]['value'] === 1 && $compras['metrics'][1]['value'] === 1;
        });
});

it('limits the transfer summary to the assigned site when transfers are installed', function (): void {
    if (! Schema::hasTable('transferencias_existencias')) {
        Schema::create('transferencias_existencias', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('sede_origen_id');
            $table->unsignedBigInteger('sede_destino_id');
            $table->string('codigo');
            $table->string('estado');
            $table->timestamp('creado_en')->nullable();
        });
    }

    $user = SpanishAccessFixture::user('compras_logistica');
    $scope = SpanishAccessFixture::organization();
    $otherSiteId = DB::table('sedes')->insertGetId([
        'empresa_id' => $scope['empresa_id'], 'codigo' => 'SEDE-B', 'nombre' => 'Sede B',
        'activa' => true, 'creado_en' => now(), 'actualizado_en' => now(),
    ]);
    DB::table('transferencias_existencias')->insert([
        ['empresa_id' => $scope['empresa_id'], 'sede_origen_id' => $scope['sede_id'], 'sede_destino_id' => $otherSiteId,
            'codigo' => 'TRF-VISIBLE', 'estado' => 'en tránsito', 'creado_en' => now()],
        ['empresa_id' => $scope['empresa_id'], 'sede_origen_id' => $otherSiteId, 'sede_destino_id' => $otherSiteId,
            'codigo' => 'TRF-AJENA', 'estado' => 'solicitada', 'creado_en' => now()],
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSee('TRF-VISIBLE')->assertDontSee('TRF-AJENA')
        ->assertViewHas('secciones', function (array $secciones): bool {
            $transferencias = collect($secciones)->firstWhere('title', 'Transferencias');

            return $transferencias['metrics'][0]['value'] === 1;
        });
});

it('renders the administrator dashboard through both existing admin entry points', function (): void {
    $user = SpanishAccessFixture::user('administrador');

    $this->actingAs($user)
        ->get(route('management.dashboard'))
        ->assertOk()
        ->assertViewIs('paneles.dashboard')
        ->assertViewHas('products', 0)
        ->assertSee('No hay productos registrados');

    $this->actingAs($user)
        ->get(route('legacy.admin.dashboard'))
        ->assertOk()
        ->assertViewIs('paneles.dashboard');
});

it('redirects administrators from the shared account route to the management dashboard', function (): void {
    $user = SpanishAccessFixture::user('administrador');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('management.dashboard'));
});

it('renders the unified profile for every configured role', function (): void {
    $this->seed(RbacInicialSeeder::class);

    foreach (User::availableRoleCodes() as $role) {
        $user = SpanishAccessFixture::user($role);

        $this->actingAs($user)
            ->get(route('account.profile.show'))
            ->assertOk()
            ->assertSee('Mi perfil')
            ->assertSee('Datos personales')
            ->assertSee('Seguridad de la cuenta')
            ->assertSee('Preferencias')
            ->assertSee('Sesiones activas');
    }
});

it('forbids non administrators from the administrator dashboard route', function (): void {
    $user = User::factory()->create(['rol' => 'marketing']);

    $this->actingAs($user)
        ->get(route('management.dashboard'))
        ->assertForbidden();
});

it('muestra ventas confirmadas y existencias reales por empresa en el dashboard', function (): void {
    $organizacion = SpanishAccessFixture::organization();
    $administrador = SpanishAccessFixture::user('administrador');
    $categoria = Categoria::factory()->create(['empresa_id' => $organizacion['empresa_id']]);
    $producto = Producto::factory()->create([
        'categoria_id' => $categoria->id,
        'empresa_id' => $organizacion['empresa_id'],
        'nombre' => 'Equipo de inventario',
        'existencias' => 99,
    ]);

    DB::table('existencias_almacen')->insert([
        'almacen_id' => $organizacion['almacen_id'],
        'sede_id' => $organizacion['sede_id'],
        'empresa_id' => $organizacion['empresa_id'],
        'producto_id' => $producto->id,
        'cantidad_fisica' => 0,
        'cantidad_reservada' => 0,
        'actualizado_en' => now(),
    ]);

    $ventasPrueba = [
        ['codigo' => 'V-ACTUAL', 'estado' => 'confirmada', 'moneda' => 'PEN', 'total' => 450, 'cantidad' => 2, 'fecha' => now()->startOfMonth()->addDays(2)],
        ['codigo' => 'V-ANTERIOR', 'estado' => 'confirmada', 'moneda' => 'PEN', 'total' => 300, 'cantidad' => 3, 'fecha' => now()->subMonthNoOverflow()->startOfMonth()->addDays(2)],
        ['codigo' => 'V-ANULADA', 'estado' => 'anulada', 'moneda' => 'PEN', 'total' => 900, 'cantidad' => 9, 'fecha' => now()->startOfMonth()->addDays(3)],
        ['codigo' => 'V-OTRA-MONEDA', 'estado' => 'confirmada', 'moneda' => 'USD', 'total' => 700, 'cantidad' => 7, 'fecha' => now()->startOfMonth()->addDays(4)],
    ];

    foreach ($ventasPrueba as $ventaPrueba) {
        $ventaId = DB::table('ventas')->insertGetId([
            'empresa_id' => $organizacion['empresa_id'],
            'sede_id' => $organizacion['sede_id'],
            'almacen_id' => $organizacion['almacen_id'],
            'usuario_id' => $administrador->id,
            'codigo' => $ventaPrueba['codigo'],
            'estado' => $ventaPrueba['estado'],
            'moneda' => $ventaPrueba['moneda'],
            'subtotal' => $ventaPrueba['total'],
            'descuento' => 0,
            'impuestos' => 0,
            'total' => $ventaPrueba['total'],
            'fecha_venta' => $ventaPrueba['fecha'],
            'creado_en' => $ventaPrueba['fecha'],
            'actualizado_en' => $ventaPrueba['fecha'],
            'canal' => 'presencial',
        ]);

        DB::table('detalles_ventas')->insert([
            'venta_id' => $ventaId,
            'producto_id' => $producto->id,
            'descripcion_historica' => 'Equipo de inventario',
            'cantidad' => $ventaPrueba['cantidad'],
            'precio_unitario' => $ventaPrueba['total'] / $ventaPrueba['cantidad'],
            'descuento' => 0,
            'tasa_impuesto' => 0,
            'impuesto' => 0,
            'total_linea' => $ventaPrueba['total'],
        ]);
    }

    $respuesta = $this->withoutVite()
        ->actingAs($administrador)
        ->get(route('management.dashboard'));

    $respuesta->assertOk()
        ->assertViewHas('salesThisMonth', 450.0)
        ->assertViewHas('ordersCount', 0)
        ->assertViewHas('lowStock', 1)
        ->assertSee('Productos sin existencias')
        ->assertSee('0 unidades')
        ->assertSee('5 unidades vendidas')
        ->assertSee('S/ 750.00');
});
