<?php

namespace App\Servicios\Compartidos\Paneles;

use App\Models\Comercio\Cotizacion;
use App\Models\Comercio\Cupon;
use App\Models\Comercio\Pedido;
use App\Models\Comercio\Venta;
use App\Models\Compras\Compra;
use App\Models\Compras\Proveedor;
use App\Models\Inventario\MovimientoInventario;
use App\Models\Inventario\TransferenciaExistencia;
use App\Models\Marketing\Campania;
use App\Models\User;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Compartidos\Seguridad\ServicioMenuDinamico;
use App\Servicios\Gestion\InventarioLogistica\ServicioInventario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

final class ServicioDashboardOperativo
{
    private const ROLES_OPERATIVOS = ['compras_logistica', 'ventas_mayoristas', 'ventas_minoristas', 'marketing'];

    public function __construct(
        private readonly ServicioAutorizacion $autorizacion,
        private readonly ServicioMenuDinamico $menus,
        private readonly ServicioInventario $inventario,
    ) {}

    public function correspondeA(User $usuario): bool
    {
        return $usuario->rolesPorSedeVigentes()->whereIn('roles.codigo', self::ROLES_OPERATIVOS)->exists();
    }

    /** @return array<string, mixed> */
    public function datos(User $usuario): array
    {
        $roles = $usuario->rolesPorSedeVigentes()->whereIn('roles.codigo', self::ROLES_OPERATIVOS)
            ->pluck('roles.codigo')->unique()->values()->all();
        $enlaces = collect($this->menus->paraUsuario($usuario)['grupos'] ?? [])
            ->flatMap(static fn (array $grupo): array => $grupo['items'] ?? [])
            ->filter(static fn (array $item): bool => ($item['enabled'] ?? false) && is_string($item['route'] ?? null))
            ->unique('route')->values();
        $rutas = $enlaces->pluck('route')->all();
        $secciones = [];

        $this->agregarRegistros($secciones, $usuario, $rutas, 'gestion.compras.consultar',
            Compra::query()->where('activo', true), 'Compras', 'bi-cart-plus', 'management.purchases', 'Compra',
            ['Pendientes de aprobación' => 'Pendiente', 'Pendientes de recepción' => 'Aprobada', 'Recibidas' => 'Recibida']);

        $permisoProductos = $this->autorizacion->allows($usuario, 'gestion.inventario.consultar')
            ? 'gestion.inventario.consultar'
            : ($this->autorizacion->allows($usuario, 'gestion.productos.consultar') ? 'gestion.productos.consultar' : null);
        if ($permisoProductos !== null
            && Schema::hasTable('existencias_almacen')
            && ($this->autorizacion->allowsGlobal($usuario, $permisoProductos)
                || $this->autorizacion->activeSiteIdFor($usuario) !== null)) {
            $alcance = $this->inventario->alcanceConsulta($usuario, $permisoProductos);
            $resumen = $this->inventario->resumenProductos($alcance);
            $secciones[] = $this->seccion($permisoProductos === 'gestion.inventario.consultar' ? 'Inventario por almacén' : 'Productos',
                'bi-boxes', $permisoProductos === 'gestion.inventario.consultar' ? 'management.inventory' : 'management.products', $rutas, [
                    ['label' => 'Productos con existencias', 'value' => $resumen['productos_con_existencias']],
                    ['label' => 'Stock bajo', 'value' => $resumen['productos_bajo_stock_minimo']],
                    ['label' => 'Sin existencias', 'value' => $resumen['productos_sin_existencias']],
                ]);
            if ($permisoProductos === 'gestion.inventario.consultar' && Schema::hasTable('movimientos_inventario')) {
                $movimientos = $this->autorizacion->scopeRecordsFor(
                    MovimientoInventario::query(), $usuario, 'gestion.inventario.consultar');
                $recientes = (clone $movimientos)->latest('creado_en')->limit(4)
                    ->get(['id', 'tipo_movimiento', 'cantidad'])
                    ->map(static fn (MovimientoInventario $movimiento): array => [
                        'label' => 'Movimiento #'.$movimiento->id,
                        'detail' => $movimiento->tipo_movimiento.' · '.$movimiento->cantidad.' unidades',
                    ])->all();
                $secciones[] = $this->seccion('Movimientos de inventario', 'bi-arrow-left-right',
                    'management.inventory.movements', $rutas,
                    [['label' => 'Movimientos registrados', 'value' => (clone $movimientos)->count()]], $recientes);
            }
            if ($permisoProductos === 'gestion.inventario.consultar' && Schema::hasTable('transferencias_existencias')) {
                $transferencias = TransferenciaExistencia::query()->where('empresa_id', $alcance['empresa_id'])
                    ->when($alcance['sede_id'] !== null, static fn (Builder $consulta): Builder => $consulta
                        ->where(static fn (Builder $sedes): Builder => $sedes
                            ->where('sede_origen_id', $alcance['sede_id'])
                            ->orWhere('sede_destino_id', $alcance['sede_id'])));
                $recientes = (clone $transferencias)->latest('creado_en')->limit(4)->get(['id', 'codigo', 'estado'])
                    ->map(static fn (TransferenciaExistencia $transferencia): array => [
                        'label' => $transferencia->codigo,
                        'detail' => 'Estado: '.$transferencia->estado,
                    ])->all();
                $secciones[] = $this->seccion('Transferencias', 'bi-arrow-left-right',
                    'management.inventory.preview.transfers', $rutas, [
                        ['label' => 'Transferencias de tu sede', 'value' => (clone $transferencias)->count()],
                        ['label' => 'En tránsito', 'value' => (clone $transferencias)->where('estado', 'en tránsito')->count()],
                    ], $recientes);
            }
        }

        if ($this->autorizacion->allows($usuario, 'gestion.proveedores.consultar')
            && Schema::hasTable('proveedores')
            && ($this->autorizacion->allowsGlobal($usuario, 'gestion.proveedores.consultar')
                || $this->autorizacion->activeSiteIdFor($usuario) !== null)) {
            $empresaId = $this->autorizacion->activeCompanyId();
            if ($empresaId !== null) {
                $secciones[] = $this->seccion('Proveedores', 'bi-truck', 'management.suppliers', $rutas, [
                    ['label' => 'Proveedores activos', 'value' => Proveedor::query()
                        ->where('empresa_id', $empresaId)->where('activo', true)->count()],
                ]);
            }
        }

        $this->agregarRegistros($secciones, $usuario, $rutas, 'gestion.cotizaciones.consultar',
            Cotizacion::query()->where('activo', true), 'Cotizaciones', 'bi-file-earmark-text',
            'management.quotations', 'Cotización',
            ['Pendientes' => ['Borrador', 'Pendiente', 'Enviada'], 'Aprobadas' => 'Aprobada']);
        $this->agregarRegistros($secciones, $usuario, $rutas, 'gestion.ventas.consultar',
            Venta::query(), 'Ventas', 'bi-receipt', 'management.sales', 'Venta',
            ['Confirmadas' => 'confirmada', 'Anuladas' => 'anulada']);
        $this->agregarRegistros($secciones, $usuario, $rutas, 'gestion.pedidos.consultar',
            Pedido::query(), 'Pedidos', 'bi-bag-check', 'management.orders', 'Pedido',
            ['Pendientes' => 'Pendiente', 'En proceso' => 'En proceso']);

        $empresaId = $this->autorizacion->activeCompanyId();
        if ($empresaId !== null && $this->autorizacion->activeSiteIdFor($usuario) !== null) {
            if ($this->autorizacion->allows($usuario, 'gestion.campanias.consultar') && Schema::hasTable('campanas_publicitarias')) {
                $campanas = Campania::query()->where('empresa_id', $empresaId);
                $secciones[] = $this->seccion('Campañas', 'bi-megaphone', 'management.campaigns', $rutas, [
                    ['label' => 'Campañas registradas', 'value' => (clone $campanas)->count()],
                    ['label' => 'Campañas activas', 'value' => (clone $campanas)->where('activo', true)->count()],
                ]);
            }
            if ($this->autorizacion->allows($usuario, 'gestion.cupones.consultar') && Schema::hasTable('cupones')) {
                $cupones = Cupon::query()->where('empresa_id', $empresaId);
                $secciones[] = $this->seccion('Cupones', 'bi-ticket-perforated', 'management.coupons', $rutas, [
                    ['label' => 'Cupones registrados', 'value' => (clone $cupones)->count()],
                    ['label' => 'Cupones activos', 'value' => (clone $cupones)->where('activo', true)->count()],
                ]);
            }
        }

        return [
            'dashboardTitle' => count($roles) === 1 ? match ($roles[0]) {
                'compras_logistica' => 'Resumen de compras e inventario',
                'ventas_mayoristas' => 'Resumen comercial mayorista',
                'ventas_minoristas' => 'Resumen comercial minorista',
                'marketing' => 'Resumen de marketing',
            } : 'Resumen de tu operación',
            'dashboardBodyClass' => 'modulo-dashboard',
            'dashboardNow' => now(),
            'secciones' => $secciones,
            'indicadores' => collect($secciones)->map(static fn (array $seccion): array => [
                'title' => $seccion['title'], 'icon' => $seccion['icon'],
                'label' => $seccion['metrics'][0]['label'], 'value' => $seccion['metrics'][0]['value'],
            ])->all(),
            'enlaces' => $enlaces->reject(static fn (array $item): bool => in_array($item['route'], ['dashboard', 'management.dashboard'], true))
                ->take(9)->all(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $secciones
     * @param  array<int, string>  $rutas
     * @param  array<string, string|array<int, string>>  $estados
     */
    private function agregarRegistros(array &$secciones, User $usuario, array $rutas, string $permiso,
        Builder $consulta, string $titulo, string $icono, string $ruta, string $singular, array $estados): void
    {
        if (! $this->autorizacion->allows($usuario, $permiso) || ! Schema::hasTable($consulta->getModel()->getTable())) {
            return;
        }

        $consulta = $this->autorizacion->scopeRecordsFor($consulta, $usuario, $permiso);
        $metricas = [['label' => 'Registros visibles', 'value' => (clone $consulta)->count()]];
        foreach ($estados as $etiqueta => $estado) {
            $metricas[] = ['label' => $etiqueta, 'value' => (clone $consulta)->whereIn('estado', (array) $estado)->count()];
        }
        $recientes = (clone $consulta)->latest('creado_en')->limit(4)->get(['id', 'estado'])
            ->map(static fn ($registro): array => [
                'label' => $singular.' #'.$registro->id,
                'detail' => 'Estado: '.$registro->estado,
            ])->all();
        $secciones[] = $this->seccion($titulo, $icono, $ruta, $rutas, $metricas, $recientes);
    }

    /**
     * @param  array<int, string>  $rutas
     * @param  array<int, array{label:string,value:int}>  $metricas
     * @param  array<int, array{label:string,detail:string}>  $recientes
     * @return array<string, mixed>
     */
    private function seccion(string $titulo, string $icono, string $ruta, array $rutas,
        array $metricas, array $recientes = []): array
    {
        return [
            'title' => $titulo,
            'icon' => $icono,
            'route' => in_array($ruta, $rutas, true) ? $ruta : null,
            'metrics' => $metricas,
            'recent' => $recientes,
        ];
    }
}
