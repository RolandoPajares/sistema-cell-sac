<?php

namespace App\Servicios\Publico\Paginas;

use App\Mail\ConfirmacionMensajeContacto;
use App\Models\Comunicacion\MensajeContacto;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Define la responsabilidad de la clase ServicioContacto dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class ServicioContacto
{
    /** @param array{nombre:string, contacto:string, mensaje:string} $datos */
    public function registrar(array $datos): MensajeContacto
    {
        // Crea el mensaje de contacto con los datos previamente validados.
        $mensaje = MensajeContacto::create($datos + [
            'estado' => 'Nuevo',
            'creado_en' => now(),
        ]);

        if (filter_var($mensaje->contacto, FILTER_VALIDATE_EMAIL) !== false) {
            try {
                Mail::to($mensaje->contacto)->queue(new ConfirmacionMensajeContacto);
            } catch (Throwable $exception) {
                Log::warning('No se pudo enviar el acuse del formulario de contacto.', ['excepcion' => $exception::class]);
            }
        }

        return $mensaje;
    }
}
