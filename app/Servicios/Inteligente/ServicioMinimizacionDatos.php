<?php

namespace App\Servicios\Inteligente;

/**
 * Reduce el contexto antes de enviarlo a un proveedor externo.
 */
final class ServicioMinimizacionDatos
{
    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function publico(array $datos): array
    {
        return $this->limpiar($datos, [
            'id', 'nombre', 'marca', 'categoria', 'precio', 'precio_original',
            'descripcion', 'imagen', 'disponible', 'atributos', 'promocion', 'url', 'almacenamiento', 'especificaciones', 'valor',
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function privado(array $datos): array
    {
        return $this->limpiar($datos, [
            'id', 'estado', 'creado_en', 'total', 'moneda', 'cantidad', 'mensaje',
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, string>  $permitidos
     * @return array<string, mixed>
     */
    private function limpiar(array $datos, array $permitidos): array
    {
        $resultado = [];

        foreach ($datos as $clave => $valor) {
            if (! in_array($clave, $permitidos, true)) {
                continue;
            }

            if (is_array($valor)) {
                $resultado[$clave] = array_is_list($valor)
                    ? array_map(fn (mixed $item): mixed => is_array($item) ? $this->limpiar($item, $permitidos) : $item, array_slice($valor, 0, 20))
                    : $this->limpiar($valor, $permitidos);

                continue;
            }

            $resultado[$clave] = is_string($valor) ? mb_substr($valor, 0, 500) : $valor;
        }

        return $resultado;
    }
}
