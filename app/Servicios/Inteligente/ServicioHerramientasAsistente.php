<?php

namespace App\Servicios\Inteligente;

use App\Models\Catalogo\Producto;
use App\Models\Comercio\Pedido;
use App\Models\Comercio\Venta;
use App\Models\User;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Registro cerrado de herramientas de solo lectura.
 */
final class ServicioHerramientasAsistente
{
    public function __construct(
        private readonly ServicioAutorizacion $autorizacion,
        private readonly ServicioBusquedaAsistente $busqueda,
        private readonly ServicioMinimizacionDatos $minimizacion,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function definicionesPublicas(): array
    {
        return [$this->definicion('catalogo_productos_publicos', 'Repite una búsqueda del catálogo con una frase breve y clara. Conserva el modelo, la marca y el presupuesto expreso en soles.', ['consulta' => ['type' => 'string']])];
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

    /**
     * @param  array<string, mixed>  $argumentos
     * @param  array<string, mixed>  $criterios  Criterios guardados por el servidor.
     * @return array<string, mixed>
     */
    public function ejecutarPublica(string $nombre, array $argumentos, array $criterios = [], ?string $intencion = null): array
    {
        if ($nombre !== 'catalogo_productos_publicos') {
            return ['ok' => false, 'mensaje' => 'Herramienta no disponible.'];
        }

        if (! Schema::hasTable('productos')) {
            return ['ok' => true, 'productos' => []];
        }

        $consulta = $argumentos['consulta'] ?? '';
        if (! is_string($consulta)) {
            return ['ok' => false, 'mensaje' => 'La consulta debe ser un texto.'];
        }

        $resultado = $this->busqueda->buscar(mb_substr($consulta, 0, 300), $criterios, $intencion);
        $productos = new Collection($resultado['productos']->all());
        if ($productos->isNotEmpty() && Schema::hasTable('caracteristicas_productos')) {
            $productos->loadMissing('features');
        }

        return [
            ...$resultado,
            'ok' => true,
            'productos' => $productos->map(fn (Producto $producto): array => $this->minimizacion->publico([
                'id' => (int) $producto->id,
                'nombre' => $producto->nombre,
                'marca' => $producto->marca,
                'categoria' => $producto->category?->nombre ?? $producto->categoria,
                'precio' => (float) $producto->effective_price,
                'precio_original' => $producto->precio_original,
                'imagen' => $producto->url_imagen_principal,
                'disponible' => (int) $producto->existencias_disponibles > 0,
                'url' => route('catalog.show', ['product' => $producto]),
                'almacenamiento' => $producto->almacenamiento,
                'especificaciones' => $producto->relationLoaded('features') ? $producto->features->take(12)->map(
                    fn ($caracteristica): array => ['nombre' => $caracteristica->nombre, 'valor' => $caracteristica->valor],
                )->values()->all() : [],
            ]))->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function ejecutarPrivada(User $usuario, string $nombre, array $argumentos): array
    {
        if ($nombre === 'mis_pedidos_autorizados') {
            if (! $this->autorizacion->allows($usuario, 'gestion.pedidos.consultar')) {
                return ['ok' => false, 'mensaje' => 'Acceso denegado.'];
            }

            $consultaPedidos = $this->autorizacion->scopeRecordsFor(Pedido::query(), $usuario, 'gestion.pedidos.consultar', 'usuario_id');
            $pendientes = (clone $consultaPedidos)->where('estado', 'Pendiente')->count();
            $pedidos = $consultaPedidos->latest('creado_en')->limit(10)->get(['id', 'estado', 'total', 'creado_en']);

            return ['ok' => true, 'pendientes' => $pendientes, 'pedidos' => $pedidos->map(fn (Pedido $pedido): array => $this->minimizacion->privado([
                'id' => (int) $pedido->id, 'estado' => $pedido->estado, 'total' => (float) $pedido->total, 'creado_en' => optional($pedido->creado_en)->toDateString(),
            ]))->all()];
        }

        if ($nombre === 'resumen_ventas_autorizadas') {
            if (! $this->autorizacion->allows($usuario, 'gestion.ventas.consultar')) {
                return ['ok' => false, 'mensaje' => 'Acceso denegado.'];
            }

            $hoy = now();
            $ventas = $this->autorizacion->scopeRecordsFor(Venta::query(), $usuario, 'gestion.ventas.consultar')
                ->where('estado', 'confirmada')
                ->where('fecha_venta', '>=', $hoy->copy()->startOfMonth())
                ->where('fecha_venta', '<', $hoy->copy()->startOfMonth()->addMonth())
                ->selectRaw('moneda, SUM(total) AS total')->groupBy('moneda')->orderBy('moneda')->get();

            return ['ok' => true, 'ventas' => $ventas->map(fn (object $venta): array => $this->minimizacion->privado([
                'total' => (float) $venta->total, 'moneda' => $venta->moneda,
            ]))->all()];
        }

        return ['ok' => false, 'mensaje' => 'Herramienta no disponible.'];
    }

    /** @param array<string, array<string, string>> $properties */
    private function definicion(string $name, string $description, array $properties): array
    {
        return ['name' => $name, 'description' => $description, 'parameters' => ['type' => 'OBJECT', 'properties' => $properties, 'required' => array_keys($properties)]];
    }
}
