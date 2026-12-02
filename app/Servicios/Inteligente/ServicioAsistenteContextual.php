<?php

namespace App\Servicios\Inteligente;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Orquesta los asistentes público y privado sin mezclar sus contextos. */
final class ServicioAsistenteContextual
{
    public function __construct(private readonly GeminiService $gemini, private readonly ServicioHerramientasAsistente $herramientas) {}

    /** @return array{mensaje:string,datos:array<string,mixed>} */
    public function responderPublico(string $consulta, array $historial = []): array
    {
        $datos = $this->herramientas->ejecutarPublica('catalogo_productos_publicos', ['consulta' => $consulta]);
        $mensaje = $this->respuestaLocalPublica($datos);
        $ia = config('services.gemini.public_enabled')
            ? $this->gemini->responderConHerramientas($consulta, ['ambito' => 'publico', 'datos' => $datos], $this->herramientas->definicionesPublicas(), fn (string $nombre, array $argumentos): array => $this->herramientas->ejecutarPublica($nombre, $argumentos), $historial)
            : null;
        $this->auditar(null, 'publico', 'catalogo_productos_publicos', true);

        return ['mensaje' => $ia ?? $mensaje, 'datos' => $datos];
    }

    /** @return array{mensaje:string,datos:array<string,mixed>} */
    public function responderPrivado(User $usuario, string $consulta, array $historial = []): array
    {
        $definiciones = $this->herramientas->definicionesPrivadas($usuario);
        $nombres = array_map(static fn (array $tool): string => (string) $tool['name'], $definiciones);
        $datos = ['herramientas' => $nombres];
        $mensaje = $nombres === [] ? 'Tu usuario no tiene herramientas de consulta habilitadas en el alcance vigente.' : 'Puedo consultar únicamente la información autorizada para tu usuario y su alcance actual.';
        $consultaNormalizada = mb_strtolower($consulta);

        // Si en el panel preguntan por celulares (y no por pedidos o ventas) se responde igual que en la tienda.
        // Antes el cliente recibia siempre "Puedo consultar unicamente..." y parecia que la IA no funcionaba.
        if (! str_contains($consultaNormalizada, 'pedido') && ! str_contains($consultaNormalizada, 'venta')) {
            return $this->responderPublico($consulta, $historial);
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

        return ['mensaje' => $ia ?? $mensaje, 'datos' => $datos];
    }

    /** @param array<string,mixed> $datos */
    private function respuestaLocalPublica(array $datos): string
    {
        $productos = $datos['productos'] ?? [];
        if (! is_array($productos) || $productos === []) {
            return 'No encontré productos públicos que coincidan con tu consulta.';
        }

        return 'Encontré '.count($productos).' producto(s) público(s): '.collect($productos)->map(fn (array $producto): string => (string) ($producto['nombre'] ?? 'Producto').' (S/ '.number_format((float) ($producto['precio'] ?? 0), 2).')')->join(', ').'.';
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
