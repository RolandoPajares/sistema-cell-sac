<?php

namespace App\Servicios\Inteligente;

use App\Models\Catalogo\Producto;
use App\Models\Comercio\Pedido;
use App\Models\Comercio\Venta;
use App\Models\User;
use App\Servicios\Compartidos\Catalogo\ServicioCatalogo;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Registro cerrado de herramientas de solo lectura.
 */
final class ServicioHerramientasAsistente
{
    public function __construct(
        private readonly ServicioAutorizacion $autorizacion,
        private readonly ServicioCatalogo $catalogo,
        private readonly ServicioMinimizacionDatos $minimizacion,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function definicionesPublicas(): array
    {
        return [$this->definicion('catalogo_productos_publicos', 'Consulta productos activos con precio comercial público.', ['consulta' => ['type' => 'string']])];
    }

    /** @return array<int, array<string, mixed>> */
    public function definicionesPrivadas(?User $usuario): array
    {
        if (! $usuario instanceof User) {
            return [];
        }

        $definiciones = [];
        if ($this->autorizacion->allows($usuario, 'gestion.pedidos.consultar')) {
            $definiciones[] = $this->definicion('mis_pedidos_autorizados', 'Consulta los pedidos permitidos por el alcance del usuario.', []);
        }
        if ($this->autorizacion->allows($usuario, 'gestion.ventas.consultar')) {
            $definiciones[] = $this->definicion('resumen_ventas_autorizadas', 'Consulta un resumen de ventas en el alcance autorizado.', []);
        }

        return $definiciones;
    }

    /** @return array<string, mixed> */
    public function ejecutarPublica(string $nombre, array $argumentos): array
    {
        if ($nombre !== 'catalogo_productos_publicos') {
            return ['ok' => false, 'mensaje' => 'Herramienta no disponible.'];
        }

        if (! Schema::hasTable('productos')) {
            return ['ok' => true, 'productos' => []];
        }

        $consulta = trim(mb_substr((string) ($argumentos['consulta'] ?? ''), 0, 80));
        $filtros = $consulta === '' ? [] : ['q' => $consulta];
        try {
            $productos = $this->catalogo->query($filtros)->limit(8)->get();
        } catch (Throwable) {
            return ['ok' => true, 'productos' => []];
        }

        return [
            'ok' => true,
            'productos' => $productos->map(fn (Producto $producto): array => $this->minimizacion->publico([
                'id' => (int) $producto->id,
                'nombre' => $producto->nombre,
                'marca' => $producto->marca,
                'categoria' => $producto->category?->nombre ?? $producto->categoria,
                'precio' => (float) $producto->effective_price,
                'precio_original' => $producto->precio_original,
                'descripcion' => $producto->descripcion,
                'imagen' => $producto->url_imagen_principal,
                'disponible' => $this->disponibleComercial((int) $producto->id),
                'atributos' => $producto->features->mapWithKeys(fn (object $feature): array => [$feature->nombre => $feature->valor])->all(),
            ]))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function ejecutarPrivada(User $usuario, string $nombre, array $argumentos): array
    {
        if ($nombre === 'mis_pedidos_autorizados') {
            if (! $this->autorizacion->allows($usuario, 'gestion.pedidos.consultar')) {
                return ['ok' => false, 'mensaje' => 'Acceso denegado.'];
            }

            $pedidos = $this->autorizacion->scopeRecordsFor(Pedido::query(), $usuario, 'gestion.pedidos.consultar', 'usuario_id')
                ->latest('creado_en')->limit(10)->get(['id', 'estado', 'total', 'creado_en']);

            return ['ok' => true, 'pedidos' => $pedidos->map(fn (Pedido $pedido): array => $this->minimizacion->privado([
                'id' => (int) $pedido->id, 'estado' => $pedido->estado, 'total' => (float) $pedido->total, 'creado_en' => optional($pedido->creado_en)->toDateString(),
            ]))->all()];
        }

        if ($nombre === 'resumen_ventas_autorizadas') {
            if (! $this->autorizacion->allows($usuario, 'gestion.ventas.consultar')) {
                return ['ok' => false, 'mensaje' => 'Acceso denegado.'];
            }

            $ventas = $this->autorizacion->scopeRecordsFor(Venta::query(), $usuario, 'gestion.ventas.consultar')
                ->where('estado', 'confirmada')->latest('fecha_venta')->limit(10)->get(['id', 'total', 'moneda', 'fecha_venta']);

            return ['ok' => true, 'ventas' => $ventas->map(fn (object $venta): array => $this->minimizacion->privado([
                'id' => (int) $venta->id, 'total' => (float) $venta->total, 'moneda' => $venta->moneda, 'creado_en' => optional($venta->fecha_venta)->toDateString(),
            ]))->all()];
        }

        return ['ok' => false, 'mensaje' => 'Herramienta no disponible.'];
    }

    private function disponibleComercial(int $productoId): bool
    {
        if (! Schema::hasTable('existencias_almacen')) {
            return false;
        }

        return DB::table('existencias_almacen as existencia')
            ->join('almacenes as almacen', 'almacen.id', '=', 'existencia.almacen_id')
            ->where('existencia.producto_id', $productoId)->where('almacen.activo', true)->where('almacen.permite_venta', true)
            ->whereColumn('existencia.cantidad_fisica', '>', 'existencia.cantidad_reservada')->exists();
    }

    /** @param array<string, array<string, string>> $properties */
    private function definicion(string $name, string $description, array $properties): array
    {
        return ['name' => $name, 'description' => $description, 'parameters' => ['type' => 'OBJECT', 'properties' => $properties, 'required' => array_keys($properties)]];
    }
}
