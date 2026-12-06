<?php

use App\Models\Comercio\CasoSoporte;
use App\Models\ConfiguracionSistema;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\SpanishAccessFixture;

beforeEach(function (): void {
    if (! Schema::hasTable('casos_soporte')) {
        Schema::create('casos_soporte', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('sede_id');
            $table->unsignedInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('asignado_a_usuario_id')->nullable();
            $table->string('codigo', 50);
            $table->string('asunto', 180);
            $table->string('estado', 30)->default('abierto');
            $table->string('prioridad', 20)->default('normal');
            $table->dateTime('creado_en')->useCurrent();
            $table->dateTime('actualizado_en')->useCurrent();
            $table->index(['empresa_id', 'sede_id', 'estado']);
        });
    }
});

it('persists system configuration through the versioned schema', function (): void {
    $administrator = SpanishAccessFixture::user('administrador');
    $organization = SpanishAccessFixture::organization();
    expect(app(ServicioAutorizacion::class)->allows($administrator, 'gestion.configuracion.actualizar'))->toBeTrue();

    $this->actingAs($administrator)
        ->withSession(['sede_actual_id' => $organization['sede_id']])
        ->put(route('management.configuration.update'), [
            'grupo' => 'general',
            'alcance' => 'global',
            'configuracion' => [
                'nombre_sistema' => 'Technology Cell QA',
                'idioma' => 'es',
                'zona_horaria' => 'America/Lima',
                'registros_por_pagina' => 25,
            ],
        ])
        ->assertRedirect(route('management.general_settings'));

    $this->assertDatabaseHas('configuraciones_sistema', [
        'empresa_id' => $organization['empresa_id'],
        'grupo' => 'general',
        'clave' => 'nombre_sistema',
    ]);
});

it('reloads the saved configuration in each authorized settings page', function (string $group, string $routeName, string $key, int $value): void {
    $administrator = SpanishAccessFixture::user('administrador');
    $organization = SpanishAccessFixture::organization();

    $this->actingAs($administrator)
        ->withSession(['sede_actual_id' => $organization['sede_id']])
        ->followingRedirects()
        ->put(route('management.configuration.update'), [
            'grupo' => $group,
            'alcance' => 'sede',
            'sede_id' => $organization['sede_id'],
            'configuracion' => [$key => $value],
        ])
        ->assertOk()
        ->assertViewIs('gestion.configuracion.'.$group.'.configurar')
        ->assertViewHas('configuracion', [$key => $value]);

    expect(ConfiguracionSistema::query()->sole()->valor_json)->toBe(['valor' => $value]);

    $this->actingAs(SpanishAccessFixture::user('marketing'))
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'commercial' => ['parametros-comerciales', 'management.commercial_parameters', 'vigencia_cotizacion', 42],
    'inventory' => ['inventario', 'management.inventory_settings', 'stock_minimo_alerta', 12],
    'finance' => ['finanzas', 'management.finance_settings', 'redondeo_monetario', 3],
]);

it('does not write company-wide settings when the selected site is missing', function (): void {
    $administrator = SpanishAccessFixture::user('administrador');
    $organization = SpanishAccessFixture::organization();

    $this->actingAs($administrator)
        ->withSession(['sede_actual_id' => $organization['sede_id']])
        ->putJson(route('management.configuration.update'), [
            'grupo' => 'inventario',
            'alcance' => 'sede',
            'configuracion' => ['stock_minimo_alerta' => 12],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sede_id');

    $this->assertDatabaseEmpty('configuraciones_sistema');
});

it('renders report data and closes the selected support case', function (): void {
    $administrator = SpanishAccessFixture::user('administrador');
    $organization = SpanishAccessFixture::organization();
    $case = CasoSoporte::create([
        'empresa_id' => $organization['empresa_id'],
        'sede_id' => $organization['sede_id'],
        'codigo' => 'TCK-QA-001',
        'asunto' => 'Validación del cierre',
        'estado' => 'abierto',
        'prioridad' => 'alta',
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);

    $this->actingAs($administrator)
        ->withSession(['sede_actual_id' => $organization['sede_id']])
        ->get(route('management.support'))
        ->assertOk()
        ->assertSee('data-pending-open="reportes"', false)
        ->assertSee('Reportes de soporte')
        ->assertSee('TCK-QA-001')
        ->assertSee('data-pending-detail="codigo"', false);

    $this->actingAs($administrator)
        ->patch(route('management.support.close', $case))
        ->assertRedirect(route('management.support'));

    expect(DB::table('casos_soporte')->where('id', $case->id)->value('estado'))->toBe('cerrado');
});
