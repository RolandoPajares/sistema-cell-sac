<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class TelefonoComercial implements ValidationRule
{
    public const PATRON = '\+?[0-9](?:[ \-]?[0-9]){6,14}';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('~\A'.self::PATRON.'\z~', $value) !== 1) {
            $fail('Escribe un teléfono comercial válido, con entre 7 y 15 dígitos.');
        }
    }
}
