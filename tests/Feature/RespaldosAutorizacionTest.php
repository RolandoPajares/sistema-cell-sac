<?php

use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('exige autorización global para listar, crear y descargar respaldos', function (): void {
    $usuarioSede = SpanishAccessFixture::user('ventas_minoristas');
    $organizacion = SpanishAccessFixture::organization();
    $rolId = DB::table('roles')->where('codigo', 'ventas_minoristas')->value('id');
    $permisoConsultarId = DB::table('permisos')->where('codigo', 'gestion.respaldos.consultar')->value('id');
    $permisoCrearId = DB::table('permisos')->where('codigo', 'gestion.respaldos.crear')->value('id');

    DB::table('roles_permisos')->updateOrInsert(
        ['rol_id' => $rolId, 'permiso_id' => $permisoConsultarId],
        ['alcance' => 'sede'],
    );
    DB::table('roles_permisos')->updateOrInsert(
        ['rol_id' => $rolId, 'permiso_id' => $permisoCrearId],
        ['alcance' => 'sede'],
    );
    DB::table('usuarios_sedes_roles')->updateOrInsert(
        ['usuario_id' => $usuarioSede->id, 'sede_id' => $organizacion['sede_id'], 'rol_id' => $rolId],
        ['activo' => true, 'vigente_hasta' => null],
    );

    expect(app(ServicioAutorizacion::class)->allowsGlobal($usuarioSede, 'gestion.respaldos.consultar'))->toBeFalse();

    $this->actingAs($usuarioSede)->get(route('management.backups'))->assertForbidden();
    $this->post(route('management.backups.store'))->assertForbidden();
    $this->get(route('management.backups.download', 'synthetic.sql'))->assertForbidden();

    $administrador = SpanishAccessFixture::user('administrador');
    expect(app(ServicioAutorizacion::class)->allowsGlobal($administrador, 'gestion.respaldos.consultar'))->toBeTrue()
        ->and(app(ServicioAutorizacion::class)->allowsGlobal($administrador, 'gestion.respaldos.crear'))->toBeTrue();
});
