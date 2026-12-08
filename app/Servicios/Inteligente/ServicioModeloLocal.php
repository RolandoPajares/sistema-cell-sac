<?php

namespace App\Servicios\Inteligente;

use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;
use Throwable;

final class ServicioModeloLocal
{
    private const INTENCIONES = [
        'search' => 'buscar',
        'games' => 'gaming',
        'photography' => 'camera',
        'school' => 'study',
        'work' => 'work',
        'social media' => 'social',
        'battery' => 'battery',
    ];

    public function clasificar(string $consulta): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows' || ! app()->environment('local') || ! config('services.ia_local.habilitada')) {
            return null;
        }

        if (mb_strlen($consulta) > 300 || preg_match('~(?:password|contrase(?:na|\x{00f1}a)|api[_ -]?key|secret|token\s*[:=]|\.env|<\?php)~iu', $consulta) === 1) {
            return null;
        }

        $directorio = storage_path('app/private/ia');
        $modelo = $directorio.'/qwen2.5-0.5b-instruct-q4_k_m.gguf';
        $ejecutable = $directorio.'/llama-cpu/llama-completion.exe';

        if (! is_file($modelo) || ! is_file($ejecutable)) {
            return null;
        }

        try {
            $resultado = Cache::store('file')->lock('asistente-modelo-local', 20)
                ->get(fn (): ?string => $this->ejecutar($ejecutable, $modelo, $directorio, $consulta));

            return is_string($resultado) ? $resultado : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function ejecutar(string $ejecutable, string $modelo, string $directorio, string $consulta): ?string
    {
        $temporal = tempnam($directorio, 'intencion-');
        if ($temporal === false) {
            return null;
        }

        try {
            $consulta = (string) preg_replace('/\s+/u', ' ', str_replace(['<', '>'], '', $consulta));
            $ejemplos = <<<'PROMPT'
Determine the purpose of the shopper. Output one category.
Categories: search, games, photography, school, work, social media, battery.
Request: I need to record a concert from far away.
Category: photography
Request: Does it last away from a charger?
Category: battery
Request: I need it for Minecraft.
Category: games
Request: Show me Samsung Galaxy A34.
Category: search
PROMPT;
            $prompt = $ejemplos."\nRequest: {$consulta}\nCategory:";
            if (file_put_contents($temporal, $prompt) === false) {
                return null;
            }

            $gramatica = 'root ::= " " ('.implode(' | ', array_map(fn (string $intencion): string => '"'.$intencion.'"', array_keys(self::INTENCIONES))).')';
            $proceso = new Process([
                $ejecutable, '-m', $modelo, '-f', $temporal, '-t', '4', '-c', '1024', '-n', '8',
                '--temp', '0', '--grammar', $gramatica, '--no-conversation', '--no-warmup',
                '--no-display-prompt',
            ], $directorio);
            $proceso->setTimeout(13)->run();
            $resultado = trim(str_replace('[end of text]', '', $proceso->getOutput()));

            return $proceso->isSuccessful() ? (self::INTENCIONES[$resultado] ?? null) : null;
        } finally {
            unlink($temporal);
        }
    }
}
