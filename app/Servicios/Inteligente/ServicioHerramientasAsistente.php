<?php

namespace App\Servicios\Inteligente;

use App\Models\Catalogo\Producto;
use App\Models\Comercio\Pedido;
use App\Models\Comercio\Venta;
use App\Models\User;
use App\Servicios\Compartidos\Catalogo\ServicioCatalogo;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Support\Collection;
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

        if (array_diff(array_keys($argumentos), ['consulta']) !== [] || ! is_string($argumentos['consulta'] ?? null)) {
            return ['ok' => false, 'mensaje' => 'Argumentos de herramienta no válidos.'];
        }

        if (! Schema::hasTable('productos')) {
            return ['ok' => true, 'productos' => []];
        }

        $consulta = trim(mb_substr($argumentos['consulta'], 0, 120));
        try {
            $productos = $this->buscarProductos($consulta);
            // se cargan antes las caracteristicas y la categoria, porque el proyecto no deja cargarlas una por una
            $productos->loadMissing(['features', 'category']);
        } catch (Throwable) {
            return ['ok' => true, 'productos' => []];
        }

        $ids = $productos->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $disponibles = collect();
        if ($ids !== []) {
            $disponibles = DB::table('existencias_almacen as existencia')
                ->join('almacenes as almacen', 'almacen.id', '=', 'existencia.almacen_id')
                ->whereIn('existencia.producto_id', $ids)
                ->where('almacen.activo', true)
                ->where('almacen.permite_venta', true)
                ->whereColumn('existencia.cantidad_fisica', '>', 'existencia.cantidad_reservada')
                ->distinct()
                ->pluck('existencia.producto_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip();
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
                'disponible' => $disponibles->has((int) $producto->id),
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

    /**
     * Busca productos a partir de una frase normal del cliente.
     * Antes se buscaba la frase completa ("quiero un celular para gaming...") y casi nunca encontraba nada.
     */
    private function buscarProductos(string $consulta): Collection
    {
        $texto = mb_strtolower($consulta);
        $filtros = [];

        // Precio maximo: "menor a S/1500", "hasta 800", "menos de s/. 1 200".
        if (preg_match('~(?:menor|menos|hasta|maximo|máximo|bajo)\s*(?:a|de)?\s*(?:s/\.?)?\s*(\d[\d\s.,]*)~u', $texto, $precio) === 1) {
            $filtros['max'] = (float) preg_replace('~[^\d]~', '', $precio[1]);
        }

        // Si pide algo barato se ordena del mas barato al mas caro.
        if (preg_match('~econ[oó]mic|barat~u', $texto) === 1) {
            $filtros['orden'] = 'precio_asc';
        }

        // 1) Primero se intenta con la frase completa (por ejemplo "Galaxy A55").
        if ($consulta !== '') {
            $productos = $this->catalogo->query($filtros + ['q' => $consulta])->limit(8)->get();
            if ($productos->isNotEmpty()) {
                return $productos;
            }
        }

        // 2) Luego palabra por palabra, quitando las palabras comunes.
        foreach ($this->palabrasClave($texto) as $palabra) {
            $productos = $this->catalogo->query($filtros + ['q' => $palabra])->limit(8)->get();
            if ($productos->isNotEmpty()) {
                return $productos;
            }
        }

        // 3) Si pidio un celular en general (precio, barato, recomendacion) se muestran los del catalogo con esos filtros.
        if ($filtros !== [] || preg_match('~celular|tel[eé]fono|equipo|smartphone|recomi[eé]nd~u', $texto) === 1) {
            return $this->catalogo->query($filtros)->limit(8)->get();
        }

        return collect();
    }

    /**
     * Saca las palabras importantes de la consulta.
     *
     * @return array<int, string>
     */
    private function palabrasClave(string $texto): array
    {
        $comunes = ['quiero', 'necesito', 'busco', 'tienes', 'tienen', 'hay', 'para', 'con', 'una', 'uno', 'unos', 'unas',
            'que', 'qué', 'cual', 'cuál', 'celular', 'celulares', 'telefono', 'teléfono', 'equipo', 'menor', 'menos', 'hasta',
            'mejor', 'buen', 'buena', 'bueno', 'recomiendame', 'recomiéndame', 'recomienda', 'precio', 'precios', 'soles',
            'economico', 'económico', 'economicos', 'económicos', 'barato', 'baratos', 'por', 'favor', 'los', 'las', 'del'];

        return collect(preg_split('~[^\p{L}\p{N}]+~u', $texto) ?: [])
            ->filter(fn (string $palabra): bool => mb_strlen($palabra) >= 3 && ! ctype_digit($palabra) && ! in_array($palabra, $comunes, true))
            ->unique()->take(5)->values()->all();
    }

    /** @param array<string, array<string, string>> $properties */
    private function definicion(string $name, string $description, array $properties): array
    {
        return ['name' => $name, 'description' => $description, 'parameters' => ['type' => 'OBJECT', 'properties' => $properties, 'required' => array_keys($properties)]];
    }
}
