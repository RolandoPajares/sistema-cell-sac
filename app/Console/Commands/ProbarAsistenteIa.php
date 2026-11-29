<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use App\Servicios\Inteligente\GeminiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Revisa si el asistente IA esta bien configurado y si Gemini responde.
 * Uso: php artisan technology-cell:probar-ia
 */
#[Signature('technology-cell:probar-ia')]
#[Description('Revisa la configuracion del asistente IA y hace una consulta de prueba a Gemini')]
final class ProbarAsistenteIa extends Command
{
    public function handle(): int
    {
        $config = config('services.gemini');

        // 1) Mostrar como esta configurado (sin mostrar la clave completa).
        $clave = trim((string) ($config['key'] ?? ''));
        $this->table(['Opcion', 'Valor'], [
            ['IA_HABILITADA', $config['enabled'] ? 'si' : 'no'],
            ['IA_PUBLICA_HABILITADA', $config['public_enabled'] ? 'si' : 'no'],
            ['IA_PRIVADA_HABILITADA', $config['private_enabled'] ? 'si' : 'no'],
            ['GEMINI_MODEL', (string) $config['model']],
            ['GEMINI_API_KEY', $clave === '' ? '(vacia)' : substr($clave, 0, 4).'...'.substr($clave, -4)],
            ['Endpoint', (string) $config['endpoint']],
        ]);

        if (! $config['enabled']) {
            $this->error('La IA esta apagada. Pon IA_HABILITADA=true en el .env y ejecuta php artisan config:clear.');

            return self::FAILURE;
        }

        if ($clave === '') {
            $this->error('Falta GEMINI_API_KEY en el .env. Se crea en https://aistudio.google.com/apikey');

            return self::FAILURE;
        }

        // 2) Consulta corta de prueba.
        $this->info('Enviando una consulta de prueba a Gemini...');
        $generacion = [
            'temperature' => 0,
            'maxOutputTokens' => 512,
            'thinkingConfig' => GeminiService::configuracionPensamiento((string) $config['model']),
        ];

        try {
            $respuesta = Http::asJson()->acceptJson()
                ->withHeaders(['x-goog-api-key' => $clave])
                ->connectTimeout((int) $config['connect_timeout'])
                ->timeout((int) $config['timeout'])
                ->post((string) $config['endpoint'], [
                    'contents' => [['role' => 'user', 'parts' => [['text' => 'Responde solo la palabra OK.']]]],
                    'generationConfig' => $generacion,
                ]);
        } catch (Throwable $error) {
            $this->error('No se pudo conectar con Gemini: '.$error->getMessage());

            return self::FAILURE;
        }

        if (! $respuesta->successful()) {
            $this->error('Gemini respondio HTTP '.$respuesta->status().': '.mb_substr((string) $respuesta->json('error.message', $respuesta->body()), 0, 200));
            $this->line('400 = datos invalidos, 403 = clave sin permiso, 404 = modelo no disponible (cambia GEMINI_MODEL), 429 = se acabo la cuota gratis por ahora.');

            return self::FAILURE;
        }

        $texto = collect($respuesta->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        $this->info('Gemini respondio: '.trim($texto));
        $this->info('El asistente IA esta listo.');

        return self::SUCCESS;
    }
}
