<?php

namespace App\Servicios\Compartidos\Catalogo;

use App\Models\Catalogo\Producto;
use App\Models\Catalogo\ResenaProducto;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ServicioResenasCatalogo
{
    /**
     * @param  array<string, mixed>  $datosValidados
     * @return array{resena: ResenaProducto, promedio: float, cantidad: int}
     */
    public function guardar(Producto $producto, User $usuario, array $datosValidados, bool $reemplazarComentario): array
    {
        // La relación ORM se identifica por producto y usuario autenticado, nunca por el payload.
        $atributos = Arr::only($datosValidados, ['valoracion', 'comentario']);
        if ($reemplazarComentario) {
            $atributos['comentario'] = $atributos['comentario'] ?? null;
        }

        $resena = $producto->reviews()->updateOrCreate(
            ['usuario_id' => $usuario->getKey()],
            $atributos,
        );
        $estadisticas = $this->estadisticas($producto);

        return [
            'resena' => $resena,
            ...$estadisticas,
        ];
    }

    /** @return array{promedio: float, cantidad: int} */
    public function estadisticas(Producto $producto): array
    {
        // Recalcula el resumen desde la tabla para devolver datos actuales al cliente.
        $estadisticas = DB::table('productos_resenas')
            ->where('producto_id', $producto->getKey())
            ->selectRaw('COUNT(*) AS cantidad, AVG(valoracion) AS promedio')
            ->first();

        return [
            'promedio' => round((float) ($estadisticas->promedio ?? 0), 1),
            'cantidad' => (int) ($estadisticas->cantidad ?? 0),
        ];
    }
}
