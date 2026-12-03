<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

class ValidarCuerpoJson
{
    /**
     * Rechaza escrituras sin un objeto JSON válido antes de ejecutar la validación de negocio.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->isJson(), 415, 'Se requiere application/json.');

        try {
            $body = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(400, 'El cuerpo JSON no es válido.');
        }

        abort_unless(is_object($body), 400, 'Se requiere un objeto JSON.');

        return $next($request);
    }
}
