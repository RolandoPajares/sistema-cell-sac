<?php

namespace App\Servicios\Cuenta\Perfil;

use App\Models\User;
use App\Rules\CelularPeruano;
use App\Rules\DireccionEntrega;
use App\Rules\UbicacionEntrega;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;

final class ServicioDireccionEntrega
{
    public const CAMPOS = ['direccion', 'departamento', 'provincia', 'distrito', 'telefono', 'referencia'];

    public static function reglas(bool $obligatoria): array
    {
        $requerida = $obligatoria
            ? 'required'
            : 'required_with:'.implode(',', array_map(fn (string $campo): string => 'direccion_entrega.'.$campo, self::CAMPOS));

        return [
            'direccion_entrega' => [$obligatoria ? 'required' : 'sometimes', 'array:'.implode(',', self::CAMPOS)],
            'direccion_entrega.direccion' => ['bail', $requerida, 'nullable', 'string', 'max:255', new DireccionEntrega],
            'direccion_entrega.departamento' => ['bail', $requerida, 'nullable', 'string', 'max:100', new UbicacionEntrega],
            'direccion_entrega.provincia' => ['bail', $requerida, 'nullable', 'string', 'max:100', new UbicacionEntrega],
            'direccion_entrega.distrito' => ['bail', $requerida, 'nullable', 'string', 'max:100', new UbicacionEntrega],
            'direccion_entrega.telefono' => ['bail', $requerida, 'nullable', 'string', 'max:21', new CelularPeruano],
            'direccion_entrega.referencia' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function atributos(): array
    {
        return [
            'direccion_entrega' => 'dirección de entrega',
            'direccion_entrega.direccion' => 'dirección',
            'direccion_entrega.departamento' => 'departamento',
            'direccion_entrega.provincia' => 'provincia',
            'direccion_entrega.distrito' => 'distrito o localidad',
            'direccion_entrega.telefono' => 'celular para la entrega',
            'direccion_entrega.referencia' => 'referencia',
        ];
    }

    public function guardar(User $usuario, array $direccion): void
    {
        abort_unless(Schema::hasColumn('usuarios', 'preferencias'), 503, 'El almacenamiento de direcciones requiere actualizar el esquema de cuenta.');

        $usuario->update(['preferencias' => array_replace((array) $usuario->preferencias, [
            'direccion_entrega' => Arr::only($direccion, self::CAMPOS),
        ])]);
    }
}
