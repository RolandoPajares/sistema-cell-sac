<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class DireccionEntrega implements ValidationRule
{
    public const PATRON = '(?=(?:[^\p{L}]*\p{L}){3})[\p{L}\p{M}\p{Zs}0-9.,\/#°º\-]{8,255}';

    public const MENSAJE = 'Escribe una dirección de al menos 8 caracteres, como Av. Principal 123 o Mz. A Lt. 3.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('~\A'.self::PATRON.'\z~u', $value) !== 1) {
            $fail(self::MENSAJE);
        }
    }
}
