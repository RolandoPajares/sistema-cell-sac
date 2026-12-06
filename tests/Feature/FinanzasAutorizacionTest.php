<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('permite operar cajas y consultar sesiones a un rol financiero de sede', function (): void {
    $organization = SpanishAccessFixture::organization();
    $roleId = DB::table('roles')->insertGetId([
        'codigo' => 'finanzas_sede_qa', 'nombre' => 'Finanzas sede QA',
        'descripcion' => 'Rol financiero temporal de prueba', 'alcance_permitido' => 'sede',
        'es_sistema' => false, 'activo' => true, 'creado_en' => now(), 'actualizado_en' => now(),
    ]);
    $user = User::factory()->create(['rol' => 'finanzas_sede_qa', 'acceso_controlado' => true]);

    DB::table('usuarios_sedes_roles')->insert([
        'usuario_id' => $user->id, 'sede_id' => $organization['sede_id'], 'rol_id' => $roleId,
        'alcance_asignacion' => 'sede', 'asignado_en' => now(), 'activo' => true,
    ]);

    $permissionIds = DB::table('permisos')->whereIn('codigo', [
        'gestion.pagos.consultar', 'gestion.pagos.crear', 'gestion.pagos.actualizar',
        'pantalla.admin.cash_registers.consultar',
    ])->pluck('id', 'codigo');
    foreach ($permissionIds as $permissionId) {
        DB::table('roles_permisos')->insert([
            'rol_id' => $roleId, 'permiso_id' => $permissionId, 'alcance' => 'sede', 'creado_en' => now(),
        ]);
    }

    $this->actingAs($user)->withSession(['sede_actual_id' => $organization['sede_id']])
        ->post(route('management.payments.cash_registers.store'), [
            'sede_id' => $organization['sede_id'], 'codigo' => 'CAJA-FIN-QA', 'nombre' => 'Caja financiera QA',
        ])->assertRedirect(route('management.payments.preview.cash_registers'));

    $boxId = (int) DB::table('cajas')->where('codigo', 'CAJA-FIN-QA')->value('id');
    $this->actingAs($user)->withSession(['sede_actual_id' => $organization['sede_id']])
        ->post(route('management.payments.cash_sessions.store'), [
            'caja_id' => $boxId, 'saldo_inicial' => '25.00', 'token' => 'd1111111-1111-4111-8111-111111111111',
        ])->assertRedirect();

    $sessionId = (int) DB::table('sesiones_caja')->where('caja_id', $boxId)->value('id');
    $this->actingAs($user)->withSession(['sede_actual_id' => $organization['sede_id']])
        ->get(route('management.payments.cash_sessions.show', $sessionId))->assertOk();
});

it('rechaza usuarios sin finanzas y operaciones dirigidas a otra sede', function (): void {
    $organization = SpanishAccessFixture::organization();
    $unauthorized = SpanishAccessFixture::user('marketing');

    $this->actingAs($unauthorized)->withSession(['sede_actual_id' => $organization['sede_id']])
        ->get(route('management.payments.preview.cash_registers'))->assertForbidden();

    $roleId = DB::table('roles')->insertGetId([
        'codigo' => 'finanzas_sede_aislada_qa', 'nombre' => 'Finanzas sede aislada QA',
        'descripcion' => 'Rol financiero temporal de prueba', 'alcance_permitido' => 'sede',
        'es_sistema' => false, 'activo' => true, 'creado_en' => now(), 'actualizado_en' => now(),
    ]);
    $user = User::factory()->create(['rol' => 'finanzas_sede_aislada_qa', 'acceso_controlado' => true]);
    DB::table('usuarios_sedes_roles')->insert([
        'usuario_id' => $user->id, 'sede_id' => $organization['sede_id'], 'rol_id' => $roleId,
        'alcance_asignacion' => 'sede', 'asignado_en' => now(), 'activo' => true,
    ]);
    foreach (DB::table('permisos')->whereIn('codigo', [
        'gestion.pagos.crear', 'pantalla.admin.cash_registers.consultar',
    ])->pluck('id') as $permissionId) {
        DB::table('roles_permisos')->insert([
            'rol_id' => $roleId, 'permiso_id' => $permissionId, 'alcance' => 'sede', 'creado_en' => now(),
        ]);
    }

    $otherCompanyId = DB::table('empresas')->insertGetId([
        'codigo' => 'OTRA-FIN-QA', 'razon_social' => 'Otra empresa financiera QA', 'activo' => true,
        'creado_en' => now(), 'actualizado_en' => now(),
    ]);
    $otherSiteId = DB::table('sedes')->insertGetId([
        'empresa_id' => $otherCompanyId, 'codigo' => 'OTRA-SEDE-FIN-QA', 'nombre' => 'Otra sede financiera QA',
        'activa' => true, 'creado_en' => now(), 'actualizado_en' => now(),
    ]);

    $this->actingAs($user)->withSession(['sede_actual_id' => $organization['sede_id']])
        ->post(route('management.payments.cash_registers.store'), [
            'sede_id' => $otherSiteId, 'codigo' => 'CAJA-AJENA-QA', 'nombre' => 'Caja ajena QA',
        ])->assertForbidden();

    expect(DB::table('cajas')->where('codigo', 'CAJA-AJENA-QA')->exists())->toBeFalse();
});
