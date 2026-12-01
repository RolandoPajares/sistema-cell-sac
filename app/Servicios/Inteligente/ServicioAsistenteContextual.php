<?php

namespace App\Servicios\Inteligente;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Orquesta los asistentes público y privado sin mezclar sus contextos. */
final class ServicioAsistenteContextual
{
    public function __construct(
        private readonly GeminiService $gemini,
        private readonly ServicioHerramientasAsistente $herramientas,
        private readonly ServicioModeloLocal $modeloLocal,
    ) {}

    /** @return array{mensaje:string,datos:array<string,mixed>,motor:string} */
    public function responderPublico(string $consulta, ?User $usuario = null, array $criterios = []): array
    {
        $intencion = $criterios === [] ? $this->modeloLocal->clasificar($consulta) : null;
        $datos = $this->herramientas->ejecutarPublica('catalogo_productos_publicos', ['consulta' => $consulta], $criterios, $intencion);
        $ia = null;
        if ($usuario === null && config('services.gemini.public_enabled')) {
            $puedeReintentar = $datos['productos'] === []
                && in_array($datos['tipo'] ?? '', ['ayuda', 'lista'], true)
                && preg_match('/\b(?:[a-z]+\d|\d+[a-z]+)/i', $datos['criterios']['q'] ?? '') !== 1;
            $ia = $this->gemini->responderConHerramientas(
                $consulta,
                ['ambito' => 'publico', ...$this->contextoCatalogo($datos)],
                $puedeReintentar ? $this->herramientas->definicionesPublicas() : [],
                function (string $nombre, array $argumentos) use (&$datos, $criterios): array {
                    $alternativa = $this->herramientas->ejecutarPublica($nombre, $argumentos, $criterios);
                    $originales = Arr::only($datos['criterios'] ?? [], ['marca', 'max', 'stock']);
                    if (! empty($alternativa['productos'])
                        && in_array($alternativa['tipo'], ['lista', 'comparacion'], true)
                        && Arr::only($alternativa['criterios'], array_keys($originales)) == $originales) {
                        $datos = $alternativa;
                    }

                    return $this->contextoCatalogo($datos);
                },
            );
        }
        $this->auditar($usuario, $usuario === null ? 'publico' : 'privado', 'catalogo_productos_publicos', true);

        return [
            'mensaje' => $ia ?? $this->respuestaLocalPublica($datos), 'datos' => $datos,
            'motor' => $ia !== null ? 'gemini' : ($intencion !== null ? 'modelo_local' : 'consulta_local'),
        ];
    }

    /** @param array<string, mixed> $datos */
    private function contextoCatalogo(array $datos): array
    {
        return [
            'tipo' => $datos['tipo'] ?? 'sin_resultados',
            'coincidencia_aproximada' => $datos['coincidencia_aproximada'] ?? false,
            'filtros' => Arr::only($datos['criterios'] ?? [], ['marca', 'max', 'uso', 'prioridad', 'stock']),
            'comparacion' => $datos['comparacion'] ?? null,
            'productos' => array_map(
                fn (array $producto): array => Arr::only($producto, ['id', 'nombre', 'marca', 'precio', 'disponible', 'almacenamiento', 'especificaciones']),
                $datos['productos'],
            ),
        ];
    }

    /** @return array{mensaje:string,datos:array<string,mixed>,motor:string} */
    public function responderPrivado(User $usuario, string $consulta, array $criterios = []): array
    {
        $definiciones = $this->herramientas->definicionesPrivadas($usuario);
        $nombres = array_map(static fn (array $tool): string => (string) $tool['name'], $definiciones);
        $datos = ['herramientas' => $nombres];
        $consultaNormalizada = mb_strtolower($consulta);
        $preguntaPedidos = preg_match('/\bpedidos?\b/u', $consultaNormalizada) === 1;
        $preguntaVentas = preg_match('/\bventas?\b/u', $consultaNormalizada) === 1;
        if (! $preguntaPedidos && ! $preguntaVentas) {
            return $this->responderPublico($consulta, $usuario, $criterios);
        }

        $mensaje = 'Tu rol puede consultar el catálogo público. Esta consulta interna requiere un permiso adicional.';
        if ($preguntaPedidos && in_array('mis_pedidos_autorizados', $nombres, true)) {
            $datos = $this->herramientas->ejecutarPrivada($usuario, 'mis_pedidos_autorizados', []);
            $pendientes = (int) ($datos['pendientes'] ?? 0);
            $mensaje = 'Hay '.$pendientes.' '.($pendientes === 1 ? 'pedido pendiente' : 'pedidos pendientes').' en tu alcance autorizado.';
        } elseif ($preguntaVentas && in_array('resumen_ventas_autorizadas', $nombres, true)) {
            $datos = $this->herramientas->ejecutarPrivada($usuario, 'resumen_ventas_autorizadas', []);
            $totales = collect($datos['ventas'] ?? [])->groupBy('moneda')->map(fn ($ventas): float => $ventas->sum('total'));
            $mensaje = $totales->isEmpty()
                ? 'No hay ventas confirmadas en tu alcance este mes.'
                : 'Ventas confirmadas del mes en tu alcance: '.$totales->map(fn (float $total, string $moneda): string => $moneda.' '.number_format($total, 2))->join('; ').'.';
        }
        $ia = config('services.gemini.private_enabled') && config('services.gemini.confidential_data')
            ? $this->gemini->responderConHerramientas($consulta, ['ambito' => 'privado', 'usuario_id' => (int) $usuario->getKey(), 'herramientas' => $nombres], $definiciones, fn (string $nombre, array $argumentos): array => $this->herramientas->ejecutarPrivada($usuario, $nombre, $argumentos))
            : null;
        $this->auditar($usuario, 'privado', implode(',', $nombres), $nombres !== []);

        return ['mensaje' => $ia ?? $mensaje, 'datos' => $datos, 'motor' => $ia !== null ? 'gemini' : 'consulta_local'];
    }

    /** @param array<string,mixed> $datos */
    private function respuestaLocalPublica(array $datos): string
    {
        $productos = $datos['productos'] ?? [];
        $tipo = $datos['tipo'] ?? '';
        if ($tipo === 'comparacion') {
            return $this->respuestaComparacion($productos, $datos['comparacion']);
        }
        if ($tipo === 'comparacion_incompleta') {
            return 'Necesito identificar dos celulares distintos. Escribe los dos modelos completos, por ejemplo «Compara Galaxy A27 5G con Galaxy A37», o usa «compara el primero y el segundo» después de una búsqueda.';
        }
        if (in_array($tipo, ['seleccion', 'recomendacion'], true)) {
            $producto = $productos[0] ?? null;

            return $producto === null
                ? 'Esa opción no aparece en la última lista. Pídeme que busque celulares para ver las opciones actuales.'
                : ($tipo === 'recomendacion' ? 'Con los filtros que elegiste, mi primera opción es ' : '').$producto['nombre']
                    .($tipo === 'recomendacion' ? '. Cuesta S/ ' : ' cuesta S/ ').number_format($producto['precio'], 2).'. '
                    .($producto['disponible'] ? 'Hay stock disponible.' : 'Por ahora figura sin stock.');
        }
        if ($tipo === 'ayuda') {
            return 'Dime una marca, un modelo o tu presupuesto en soles. También puedes contarme si lo necesitas para jugar, estudiar o tomar fotos.';
        }
        if ($productos === []) {
            return $tipo === 'mas'
                ? 'Ya viste todas las opciones con esos filtros. Puedes cambiar la marca o el presupuesto.'
                : 'No encontré equipos con esos filtros. Prueba otra marca o cambia el presupuesto.';
        }

        $criterios = $datos['criterios'] ?? [];
        $marca = isset($criterios['marca']) ? ' de '.$criterios['marca'] : '';
        $precio = isset($criterios['max']) ? ' hasta S/ '.number_format($criterios['max'], 2) : '';
        $orden = ($criterios['orden'] ?? '') === 'precio_asc' ? ' Ordené las opciones del menor al mayor precio.' : '';
        $introduccion = match (true) {
            $tipo === 'mas' => 'Estas son más opciones',
            $datos['coincidencia_aproximada'] ?? false => 'Encontré estas coincidencias para lo que escribiste',
            default => 'Estas son las opciones que encontré',
        };

        $mensaje = $introduccion.$marca.$precio.'.'.$orden;
        if ($tipo !== 'lista' || ! isset($criterios['max'])) {
            return $mensaje;
        }

        $sugerencia = collect($productos)->firstWhere('disponible', true);
        if ($sugerencia === null) {
            return $mensaje.' Por ahora estas opciones figuran sin stock.';
        }

        return $mensaje.' Puedes empezar por '.$sugerencia['nombre'].', que cuesta S/ '.number_format($sugerencia['precio'], 2)
            .' y está disponible. ¿Prefieres que priorice cámara, batería o juegos?';
    }

    /**
     * @param  array<int, array<string,mixed>>  $productos
     * @param  array{presupuesto:?float,recomendado_id:?int}  $comparacion
     */
    private function respuestaComparacion(array $productos, array $comparacion): string
    {
        [$primero, $segundo] = $productos;
        $diferencia = round(abs($primero['precio'] - $segundo['precio']), 2);
        $economico = $primero['precio'] <= $segundo['precio'] ? $primero : $segundo;
        $precios = $diferencia === 0.0
            ? 'Ambos cuestan S/ '.number_format($primero['precio'], 2).'.'
            : $economico['nombre'].' cuesta S/ '.number_format($diferencia, 2).' menos.';
        $presupuesto = $comparacion['presupuesto'];
        if ($presupuesto === null) {
            return $precios.' ¿Cuál es tu presupuesto en soles? Así puedo decirte cuál te conviene.';
        }

        $limite = 'S/ '.number_format($presupuesto, 2);
        $id = $comparacion['recomendado_id'];
        if ($id === null) {
            return $precios.' Ambos superan tu presupuesto de '.$limite.'. Para el más económico te faltan S/ '
                .number_format($economico['precio'] - $presupuesto, 2).'.';
        }

        $opcion = $primero['id'] === $id ? $primero : $segundo;
        $sobrante = round($presupuesto - $opcion['precio'], 2);
        $saldo = $sobrante > 0 ? ' Te quedan S/ '.number_format($sobrante, 2).' de tu presupuesto.' : ' Queda justo dentro de tu presupuesto.';
        if (! $opcion['disponible']) {
            return $opcion['nombre'].' entra en tu presupuesto de '.$limite.', pero figura sin stock.'.$saldo;
        }

        return 'Con '.$limite.' te conviene '.$opcion['nombre'].': cuesta S/ '.number_format($opcion['precio'], 2)
            .' y hay stock.'.$saldo.' '.$precios;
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
