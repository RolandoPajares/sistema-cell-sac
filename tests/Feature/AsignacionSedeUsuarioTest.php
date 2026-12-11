<?php

use Database\Seeders\RbacInicialSeeder;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('moves an existing site role to the selected active site from the administration form', function (): void {
    $this->seed(RbacInicialSeeder::class);
    $organization = SpanishAccessFixture::organization();
    $administrator = SpanishAccessFixture::user('administrador');
    $seller = SpanishAccessFixture::user('ventas_mayoristas');
    $roleId = (int) DB::table('roles')->where('codigo', 'ventas_mayoristas')->value('id');
    $centralId = DB::table('sedes')->insertGetId([
        'empresa_id' => $organization['empresa_id'],
        'codigo' => 'CENTRAL',
        'nombre' => 'Sede Central',
        'activa' => true,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);

    $this->actingAs($administrator)
        ->get(route('management.user_assignments'))
        ->assertOk()
        ->assertSee('Sede Central');

    $this->actingAs($administrator)
        ->put(route('management.user_assignments.sync', $seller), [
            'roles' => [$roleId],
            'sede_id' => $centralId,
        ])
        ->assertRedirect();

    expect(DB::table('usuarios_sedes_roles')->where('usuario_id', $seller->id)
        ->where('rol_id', $roleId)->where('sede_id', $centralId)->where('activo', true)->exists())->toBeTrue()
        ->and(DB::table('usuarios_sedes_roles')->where('usuario_id', $seller->id)
            ->where('rol_id', $roleId)->where('sede_id', $organization['sede_id'])->where('activo', true)->exists())->toBeFalse();

    $this->actingAs($administrator)
        ->put(route('management.user_assignments.sync', $seller), [
            'roles' => [$roleId],
            'sede_id' => 999999,
        ])
        ->assertSessionHasErrors('sede_id');

    expect(DB::table('usuarios_sedes_roles')->where('usuario_id', $seller->id)
        ->where('rol_id', $roleId)->where('sede_id', $centralId)->where('activo', true)->exists())->toBeTrue();
});
