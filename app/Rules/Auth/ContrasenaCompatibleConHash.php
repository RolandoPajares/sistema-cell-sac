<?php

namespace App\Rules\Auth;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ContrasenaCompatibleConHash implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (str_contains($value, "\0")) {
            $fail('La contraseña contiene un carácter no permitido.');

            return;
        }

        if (config('hashing.driver') !== 'bcrypt') {
            return;
        }

        $configurado = (int) config('hashing.bcrypt.limit');
        $maximo = $configurado > 0 ? min($configurado, 72) : 72;

        if (strlen($value) > $maximo) {
            $fail("La contraseña supera el límite de {$maximo} bytes. Prueba con una contraseña más corta.");
        }
    }
}
