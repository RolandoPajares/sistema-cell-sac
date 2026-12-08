<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class NombreCompleto implements ValidationRule
{
    public const PATRON_PALABRA = '\p{L}[\p{L}\p{M}]*(?:[\-\'’]\p{L}[\p{L}\p{M}]*)*';

    public const PATRON = self::PATRON_PALABRA.'(?:\p{Zs}+'.self::PATRON_PALABRA.')+';

    public const MENSAJE = 'Escribe tu nombre y al menos un apellido. Puedes usar letras, espacios, guiones y apóstrofos.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('~\A'.self::PATRON.'\z~u', $value) !== 1) {
            $fail(self::MENSAJE);
        }
    }
}
