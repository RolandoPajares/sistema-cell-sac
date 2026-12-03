<?php

namespace App\Servicios\Inteligente;

use App\Models\Catalogo\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Orquesta los asistentes público y privado sin mezclar sus contextos. */
final class ServicioAsistenteContextual
{
    public function __construct(
        private readonly GeminiService $gemini,
        private readonly ServicioHerramientasAsistente $herramientas,
        private readonly ServicioBusquedaAsistente $busqueda,
    ) {}

    /** @param array<string, mixed> $criterios */
    public function responderPublico(string $consulta, array $historial = [], array $criterios = []): array
    {
        return $this->responderCatalogo($consulta, $historial, $criterios, true, null);
    }

    /** @param array<string, mixed> $criterios */
    public function responderPrivado(User $usuario, string $consulta, array $historial = [], array $criterios = []): array
    {
        $definiciones = $this->herramientas->definicionesPrivadas($usuario);
        $nombres = array_map(static fn (array $tool): string => (string) $tool['name'], $definiciones);
        $datos = ['herramientas' => $nombres];
        $mensaje = $nombres === [] ? 'Tu usuario no tiene herramientas de consulta habilitadas en el alcance vigente.' : 'Puedo consultar únicamente la información autorizada para tu usuario y su alcance actual.';
        $consultaNormalizada = mb_strtolower($consulta);

        // Si en el panel preguntan por celulares (y no por pedidos o ventas) se responde igual que en la tienda.
        // Antes el cliente recibia siempre "Puedo consultar unicamente..." y parecia que la IA no funcionaba.
        if (! str_contains($consultaNormalizada, 'pedido') && ! str_contains($consultaNormalizada, 'venta')) {
            return $this->responderCatalogo($consulta, $historial, $criterios, false, $usuario);
        }

        if (str_contains($consultaNormalizada, 'pedido') && in_array('mis_pedidos_autorizados', $nombres, true)) {
            $datos = $this->herramientas->ejecutarPrivada($usuario, 'mis_pedidos_autorizados', []);
            $pendientes = collect($datos['pedidos'] ?? [])->where('estado', 'Pendiente')->count();
            $mensaje = 'Hay '.$pendientes.' '.($pendientes === 1 ? 'pedido pendiente' : 'pedidos pendientes').' en tu alcance autorizado.';
        }
        if (str_contains($consultaNormalizada, 'venta') && in_array('resumen_ventas_autorizadas', $nombres, true)) {
            $datos = $this->herramientas->ejecutarPrivada($usuario, 'resumen_ventas_autorizadas', []);
            $totales = collect($datos['ventas'] ?? [])->groupBy('moneda')->map(fn ($ventas): float => $ventas->sum('total'));
            $mensaje = $totales->isEmpty()
                ? 'No hay ventas confirmadas en tu alcance este mes.'
                : 'Ventas confirmadas del mes en tu alcance: '.$totales->map(fn (float $total, string $moneda): string => $moneda.' '.number_format($total, 2))->join('; ').'.';
        }
        $ia = config('services.gemini.private_enabled') && config('services.gemini.confidential_data')
            ? $this->gemini->responderConHerramientas($consulta, ['ambito' => 'privado', 'usuario_id' => (int) $usuario->getKey(), 'herramientas' => $nombres], $definiciones, fn (string $nombre, array $argumentos): array => $this->herramientas->ejecutarPrivada($usuario, $nombre, $argumentos), $historial)
            : null;
        $this->auditar($usuario, 'privado', implode(',', $nombres), $nombres !== []);

        return ['mensaje' => $ia ?? $mensaje, 'datos' => $datos, 'productos' => [], 'motor' => $ia === null ? 'consulta_local' : 'gemini'];
    }

    /**
     * @param  array<int, array{rol:string, texto:string}>  $historial
     * @param  array<string, mixed>  $criterios
     */
    private function responderCatalogo(string $consulta, array $historial, array $criterios, bool $usarGemini, ?User $usuario): array
    {
        $resultado = $this->busqueda->buscar($consulta, $criterios, null);
        $modelos = $resultado['productos'];
        if ($modelos->isNotEmpty()) {
            $modelos->loadMissing(['category', 'images', 'features']);
        }
        $productos = $modelos->map(fn (Producto $producto): array => [
            'id' => (int) $producto->id,
            'nombre' => $producto->nombre,
            'marca' => $producto->marca,
            'categoria' => $producto->category?->nombre ?? $producto->categoria,
            'precio' => (float) $producto->effective_price,
            'imagen' => $producto->url_imagen_principal,
            'disponible' => (int) ($producto->existencias_disponibles ?? 0) > 0,
            'url' => route('catalog.show', $producto),
        ])->values()->all();
        $contexto = $modelos->map(fn (Producto $producto): array => [
            'nombre' => $producto->nombre,
            'marca' => $producto->marca,
            'precio' => (float) $producto->effective_price,
            'atributos' => $producto->features->mapWithKeys(fn (object $feature): array => [$feature->nombre => $feature->valor])->all(),
        ])->values()->all();

        $datosHerramienta = null;
        $ia = $usarGemini && config('services.gemini.public_enabled')
            ? $this->gemini->responderConHerramientas(
                $consulta,
                ['ambito' => 'publico', 'productos' => $contexto],
                $this->herramientas->definicionesPublicas(),
                function (string $nombre, array $argumentos) use (&$datosHerramienta): array {
                    $datosHerramienta = $this->herramientas->ejecutarPublica($nombre, $argumentos);

                    return $datosHerramienta;
                },
                $historial,
            ) : null;
        if ($ia !== null && is_array($datosHerramienta['productos'] ?? null)) {
            $productos = collect($datosHerramienta['productos'])->map(static fn (array $producto): array => [
                ...$producto,
                'url' => route('catalog.show', ['product' => $producto['id']]),
            ])->values()->all();
        }
        $this->auditar($usuario, $usuario === null ? 'publico' : 'privado', 'catalogo_productos_publicos', true);

        $respuesta = [
            'mensaje' => $ia ?? $this->respuestaLocal($resultado, $productos),
            'datos' => ['productos' => $productos],
            'productos' => $productos,
            'criterios' => $resultado['criterios'],
            'motor' => $ia === null ? 'consulta_local' : 'gemini',
            'hay_mas' => $resultado['hay_mas'],
        ];
        if (isset($resultado['comparacion'])) {
            $respuesta['comparacion'] = $resultado['comparacion'];
        }

        return $respuesta;
    }

    /** @param array<string, mixed> $resultado
     * @param  array<int, array<string, mixed>>  $productos
     */
    private function respuestaLocal(array $resultado, array $productos): string
    {
        if ($resultado['tipo'] === 'comparacion_incompleta') {
            return 'Necesito dos celulares distintos para comparar. Indica ambos modelos.';
        }
        if ($productos === []) {
            return 'No encontré productos públicos que coincidan con tu consulta.';
        }
        if ($resultado['tipo'] === 'comparacion') {
            $presupuesto = $resultado['comparacion']['presupuesto'];
            if ($presupuesto === null) {
                return 'Comparé los dos modelos. Indica tu presupuesto para recomendar uno.';
            }
            $recomendado = collect($productos)->firstWhere('id', $resultado['comparacion']['recomendado_id']);
            if ($recomendado !== null) {
                $restante = $presupuesto - $recomendado['precio'];

                return 'Dentro del presupuesto: '.$recomendado['nombre'].'. Te quedan S/ '.number_format($restante, 2).'. El otro puede estar Fuera del presupuesto.';
            }
            $exceso = min(array_column($productos, 'precio')) - $presupuesto;

            return 'Ambos superan el presupuesto. El más económico excede S/ '.number_format($exceso, 2).'.';
        }
        if ($resultado['tipo'] === 'recomendacion') {
            return 'Esta es mi primera recomendación: '.$productos[0]['nombre'].'.';
        }
        if ($resultado['tipo'] === 'seleccion') {
            return 'Sobre '.$productos[0]['nombre'].': '.($productos[0]['disponible'] ? 'tiene stock disponible.' : 'no tiene stock disponible.');
        }

        return 'Encontré '.count($productos).' producto(s) público(s): '.collect($productos)->map(fn (array $producto): string => $producto['nombre'].' (S/ '.number_format($producto['precio'], 2).')')->join(', ').'.';
    }

    private function auditar(?User $usuario, string $ambito, string $herramienta, bool $autorizado): void
    {
        if (! DB::getSchemaBuilder()->hasTable('registros_auditoria')) {
            return;
        }
        DB::table('registros_auditoria')->insert([
            'usuario_id' => $usuario?->getKey(), 'accion' => 'ia.consulta', 'entidad' => 'asistente_'.$ambito,
            'entidad_id' => null, 'valores_anteriores' => null,
            'valores_nuevos' => json_encode(['herramienta' => $herramienta, 'autorizado' => $autorizado], JSON_UNESCAPED_UNICODE),
            'direccion_ip' => request()->ip(), 'creado_en' => now(),
        ]);
    }
}
