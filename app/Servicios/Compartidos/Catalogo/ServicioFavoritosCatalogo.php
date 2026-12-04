<?php

namespace App\Servicios\Compartidos\Catalogo;

use App\Models\Catalogo\FavoritoProducto;
use App\Models\Catalogo\Producto;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ServicioFavoritosCatalogo
{
    /** Alterna el registro ORM del favorito dentro de una operación protegida. */
    public function alternar(Producto $producto, User $usuario): bool
    {
        return $this->conBloqueo($producto, $usuario, function () use ($producto, $usuario): bool {
            $favorito = FavoritoProducto::query()
                ->where('producto_id', $producto->getKey())
                ->where('usuario_id', $usuario->getKey())
                ->lockForUpdate()
                ->first();

            if ($favorito !== null) {
                $favorito->delete();

                return false;
            }

            FavoritoProducto::create([
                'producto_id' => $producto->getKey(),
                'usuario_id' => $usuario->getKey(),
            ]);

            return true;
        });
    }

    public function guardar(Producto $producto, User $usuario): bool
    {
        return $this->conBloqueo($producto, $usuario, function () use ($producto, $usuario): bool {
            $favorito = FavoritoProducto::query()->firstOrCreate([
                'producto_id' => $producto->getKey(),
                'usuario_id' => $usuario->getKey(),
            ]);

            return $favorito->wasRecentlyCreated;
        });
    }

    public function existe(Producto $producto, User $usuario): bool
    {
        return FavoritoProducto::query()
            ->where('producto_id', $producto->getKey())
            ->where('usuario_id', $usuario->getKey())
            ->exists();
    }

    public function eliminar(Producto $producto, User $usuario): void
    {
        FavoritoProducto::query()
            ->where('producto_id', $producto->getKey())
            ->where('usuario_id', $usuario->getKey())
            ->delete();
    }

    private function conBloqueo(Producto $producto, User $usuario, Closure $operacion): mixed
    {
        // El bloqueo y la transacción evitan duplicados al alternar el mismo favorito.
        return Cache::lock("catalogo:favorito:{$usuario->getKey()}:{$producto->getKey()}", 5)
            ->block(3, fn (): mixed => DB::transaction($operacion));
    }
}
