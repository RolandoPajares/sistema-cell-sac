<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RbacReportesSeeder extends Seeder
{
    public const PERMISOS = [
        'resumen_completo' => 'Resumen general: información comercial, inventario y campañas',
        'resumen_logistico' => 'Resumen logístico: existencias y movimientos',
        'resumen_marketing' => 'Resumen de marketing: campañas',
        'ventas' => 'Ventas: importes y tendencias',
        'pedidos_completo' => 'Pedidos: estados, clientes e importes',
        'pedidos_despacho' => 'Pedidos: estados y cantidades para despacho',
        'productos_completo' => 'Productos: catálogo y rendimiento comercial',
        'productos_disponibilidad' => 'Productos: catálogo y disponibilidad',
        'inventario' => 'Inventario: existencias y movimientos',
        'clientes' => 'Clientes: comportamiento comercial',
        'campanas' => 'Campañas: rendimiento y conversiones',
        'exportar_pedidos' => 'Exportar pedidos con importes',
    ];

    public function run(): void
    {
        foreach (['permisos', 'modulos', 'pantallas', 'roles', 'roles_permisos', 'versiones_inicializacion_control_acceso'] as $table) {
            if (! Schema::hasTable($table)) {
                return;
            }
        }

        DB::transaction(function (): void {
            $moduleId = DB::table('modulos')->where('codigo', 'reportes')->value('id');
            $screenId = DB::table('pantallas')->where('codigo', 'admin.reports')->value('id');
            if ($moduleId === null || $screenId === null) {
                return;
            }

            $permissionTimestamps = [];
            foreach (['creado_en', 'actualizado_en'] as $timestampColumn) {
                if (Schema::hasColumn('permisos', $timestampColumn)) {
                    $permissionTimestamps[$timestampColumn] = now();
                }
            }

            foreach (self::PERMISOS as $action => $name) {
                DB::table('permisos')->insertOrIgnore([
                    'modulo_id' => $moduleId,
                    'pantalla_id' => $screenId,
                    'codigo' => 'gestion.reportes.'.$action,
                    'accion' => $action,
                    'nombre' => $name,
                    'activo' => true,
                    ...$permissionTimestamps,
                ]);
            }

            $mayoristaMenuId = DB::table('menus')->where('codigo', 'ventas_mayoristas.sidebar')->value('id');
            $screenPermissionId = DB::table('permisos')->where('codigo', 'pantalla.admin.reports.consultar')->value('id');
            if ($mayoristaMenuId !== null && $screenPermissionId !== null) {
                DB::table('elementos_menu')->insertOrIgnore([
                    'menu_id' => $mayoristaMenuId, 'codigo' => 'item.admin.reports',
                    'padre_id' => null, 'pantalla_id' => $screenId,
                    'permiso_id' => $screenPermissionId, 'etiqueta' => 'Reportes',
                    'icono' => 'bi-bar-chart', 'tipo' => 'pantalla', 'orden' => 90,
                    'habilitado' => true, 'actualizado_en' => now(),
                ]);
            }

            $marker = 'rbac-reportes-v1';
            if (DB::table('versiones_inicializacion_control_acceso')->where('codigo', $marker)->exists()) {
                return;
            }

            foreach (['compras_logistica', 'ventas_minoristas'] as $roleCode) {
                $role = DB::table('roles')->where('codigo', $roleCode)->first(['id', 'alcance_permitido']);
                if ($role === null || $screenPermissionId === null) {
                    continue;
                }
                DB::table('roles_permisos')->insertOrIgnore([
                    'rol_id' => $role->id, 'permiso_id' => $screenPermissionId,
                    'alcance' => $role->alcance_permitido, 'creado_en' => now(),
                ]);
                $menuId = DB::table('menus')->where('codigo', $roleCode.'.sidebar')->value('id');
                if ($menuId !== null) {
                    DB::table('elementos_menu')->insertOrIgnore([
                        'menu_id' => $menuId, 'codigo' => 'item.admin.reports',
                        'padre_id' => null, 'pantalla_id' => $screenId,
                        'permiso_id' => $screenPermissionId, 'etiqueta' => 'Reportes',
                        'icono' => 'bi-bar-chart', 'tipo' => 'pantalla', 'orden' => 90,
                        'habilitado' => true, 'actualizado_en' => now(),
                    ]);
                }
            }

            $defaults = [
                'administrador' => array_keys(self::PERMISOS),
                'compras_logistica' => ['resumen_logistico', 'pedidos_despacho', 'productos_disponibilidad', 'inventario'],
                'ventas_minoristas' => ['ventas', 'pedidos_completo', 'productos_completo', 'inventario', 'clientes', 'exportar_pedidos'],
                'marketing' => ['resumen_marketing', 'campanas'],
            ];

            foreach ($defaults as $roleCode => $actions) {
                $role = DB::table('roles')->where('codigo', $roleCode)->first(['id', 'alcance_permitido']);
                if ($role === null) {
                    continue;
                }
                foreach ($actions as $action) {
                    $permissionId = DB::table('permisos')->where('codigo', 'gestion.reportes.'.$action)->value('id');
                    if ($permissionId !== null) {
                        DB::table('roles_permisos')->insertOrIgnore([
                            'rol_id' => $role->id,
                            'permiso_id' => $permissionId,
                            'alcance' => $role->alcance_permitido,
                            'creado_en' => now(),
                        ]);
                    }
                }
            }

            DB::table('versiones_inicializacion_control_acceso')->insertOrIgnore([
                'codigo' => $marker, 'aplicado_en' => now(),
            ]);
        });
    }
}
