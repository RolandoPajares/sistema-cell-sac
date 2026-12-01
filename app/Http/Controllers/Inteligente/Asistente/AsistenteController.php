<?php

namespace App\Http\Controllers\Inteligente\Asistente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inteligente\Asistente\AsistenteRequest;
use App\Models\User;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Inteligente\ServicioAsistenteContextual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Controla las entradas HTTP de los asistentes público y privado. */
final class AsistenteController extends Controller
{
    private const TURNOS_GUARDADOS = 8;

    public function __construct(private readonly ServicioAsistenteContextual $asistente, private readonly ServicioAutorizacion $autorizacion) {}

    public function index(Request $request): View
    {
        $privado = $request->routeIs('assistant.private');
        $usuario = $request->user();

        return view('inteligente.asistente.panel', [
            'assistantEndpoint' => $privado ? route('assistant.private.ask') : route('assistant.ask'),
            'reiniciarEndpoint' => $privado ? route('assistant.private.reset') : route('assistant.reset'),
            'historial' => $request->session()->get($this->clave($request, $privado).'.historial', []),
            'privado' => $privado,
            'consultarPedidos' => $privado && $usuario instanceof User && $this->autorizacion->allows($usuario, 'gestion.pedidos.consultar'),
            'consultarVentas' => $privado && $usuario instanceof User && $this->autorizacion->allows($usuario, 'gestion.ventas.consultar'),
        ]);
    }

    public function ask(AsistenteRequest $request): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        $consulta = (string) $request->validated('consulta');
        $texto = mb_strtolower($consulta);
        if (preg_match('/\bpedidos?\b/u', $texto) === 1) {
            if (! $usuario instanceof User) {
                return $this->presentar($request, ['mensaje' => 'Inicia sesion para consultar tus pedidos.']);
            }
            if (! $this->autorizacion->allows($usuario, 'gestion.pedidos.consultar') || $this->autorizacion->allowsGlobal($usuario, 'gestion.pedidos.consultar')) {
                return $this->presentar($request, ['mensaje' => 'Este perfil no tiene habilitado el resumen interno de pedidos.']);
            }

            return $this->responderComoUsuario($request, $usuario);
        }
        if ($usuario instanceof User && preg_match('/\bventas?\b/u', $texto) === 1) {
            if (! $this->autorizacion->allows($usuario, 'gestion.ventas.consultar')) {
                return $this->presentar($request, ['mensaje' => 'Este perfil no tiene habilitado el resumen interno de ventas.']);
            }

            return $this->responderComoUsuario($request, $usuario);
        }

        $criterios = $request->session()->get($this->clave($request, false).'.criterios', []);

        return $this->presentar($request, $this->asistente->responderPublico($consulta, criterios: $criterios));
    }

    public function privateAsk(AsistenteRequest $request): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        return $this->responderComoUsuario($request, $usuario);
    }

    public function legacyAsk(AsistenteRequest $request): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        if ($usuario instanceof User && str_contains(mb_strtolower((string) $request->validated('consulta')), 'pedido') && $this->autorizacion->allowsGlobal($usuario, 'gestion.pedidos.consultar')) {
            return $this->presentar($request, ['mensaje' => 'Este perfil no tiene habilitado el resumen interno de pedidos.']);
        }

        return $usuario instanceof User
            ? $this->responderComoUsuario($request, $usuario)
            : $this->ask($request);
    }

    public function reiniciar(Request $request): RedirectResponse
    {
        $privado = $request->routeIs('assistant.private.reset');
        $request->session()->forget($this->clave($request, $privado));

        return redirect()->route($privado ? 'assistant.private' : 'assistant');
    }

    private function responderComoUsuario(AsistenteRequest $request, User $usuario): JsonResponse|RedirectResponse
    {
        $criterios = $request->session()->get($this->clave($request, true).'.criterios', []);
        $resultado = $this->asistente->responderPrivado($usuario, (string) $request->validated('consulta'), $criterios);

        return $this->presentar($request, $resultado, privado: true);
    }

    /** @param array<string, mixed> $resultado */
    private function presentar(AsistenteRequest $request, array $resultado, bool $privado = false): JsonResponse|RedirectResponse
    {
        $clave = $this->clave($request, $privado);
        $datos = $resultado['datos'] ?? [];
        $respuesta = [
            'mensaje' => $resultado['mensaje'],
            'productos' => $datos['productos'] ?? [],
            'hay_mas' => $datos['hay_mas'] ?? false,
            'motor' => $resultado['motor'] ?? 'consulta_local',
        ];
        if (isset($datos['comparacion'])) {
            $respuesta['comparacion'] = $datos['comparacion'];
        }
        $historial = $request->session()->get($clave.'.historial', []);
        $historial[] = ['consulta' => $request->validated('consulta'), 'respuesta' => $respuesta];
        $request->session()->put($clave.'.historial', array_slice($historial, -self::TURNOS_GUARDADOS));

        if (array_key_exists('criterios', $datos)) {
            $request->session()->put($clave.'.criterios', $datos['criterios']);
        }
        if ($privado) {
            unset($datos['criterios']);
            $respuesta['datos'] = $datos;
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'respuesta' => $respuesta])
            : redirect()->route($privado ? 'assistant.private' : 'assistant');
    }

    private function clave(Request $request, bool $privado): string
    {
        return $privado ? 'asistente.privado.'.$request->user()?->getAuthIdentifier() : 'asistente.publico';
    }
}
