<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UbicacionEntrega implements ValidationRule
{
    private const PATRON_PALABRA = '\p{L}[\p{L}\p{M}]*';

    public const PATRON = '(?=(?:[^\p{L}]*\p{L}){2})'.self::PATRON_PALABRA.'(?:\p{Zs}+'.self::PATRON_PALABRA.')*';

    public const MENSAJE = 'Escribe al menos dos letras. Usa solo letras y espacios.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('~\A'.self::PATRON.'\z~u', $value) !== 1) {
            $fail(self::MENSAJE);
        }
    }
}
