<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class CelularPeruano implements ValidationRule
{
    public const PATRON = '(?:\+51[ \-]?)?9(?:[ \-]?[0-9]){8}';

    public const MENSAJE = 'Escribe un celular peruano de 9 dígitos que empiece en 9.';

    public static function esValido(string $valor): bool
    {
        return preg_match('~\A'.self::PATRON.'\z~', $valor) === 1;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::esValido($value)) {
            $fail(self::MENSAJE);
        }
    }
}
