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
    public function __construct(private readonly ServicioAsistenteContextual $asistente, private readonly ServicioAutorizacion $autorizacion) {}

    public function index(): View
    {
        $privado = request()->routeIs('assistant.private');
        $usuario = request()->user();

        return view('inteligente.asistente.panel', [
            'assistantEndpoint' => $privado ? route('assistant.private.ask') : route('assistant.ask'),
            'privado' => $privado,
            'consultarPedidos' => $privado && $usuario instanceof User && $this->autorizacion->allows($usuario, 'gestion.pedidos.consultar'),
            'consultarVentas' => $privado && $usuario instanceof User && $this->autorizacion->allows($usuario, 'gestion.ventas.consultar'),
            'assistantHistory' => request()->session()->get($this->claveSesion($privado, $usuario).'.historial', []),
            'assistantResetUrl' => $privado ? route('assistant.private.reset') : route('assistant.reset'),
        ]);
    }

    public function ask(AsistenteRequest $request): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        $consulta = mb_strtolower((string) $request->validated('consulta'));
        if ($usuario instanceof User && str_contains($consulta, 'pedido') && ! $this->autorizacion->allows($usuario, 'gestion.pedidos.consultar')) {
            $resultado = ['mensaje' => 'Este perfil no tiene habilitado el resumen interno de pedidos.', 'datos' => []];
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'respuesta' => ['mensaje' => $resultado['mensaje'], 'productos' => []]]);
            }

            return back()->with('assistant_answer', $resultado['mensaje']);
        }

        if ($usuario instanceof User && str_contains($consulta, 'venta') && ! $this->autorizacion->allows($usuario, 'gestion.ventas.consultar')) {
            $resultado = ['mensaje' => 'Este perfil no tiene habilitado el resumen interno de ventas.', 'datos' => []];
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'respuesta' => ['mensaje' => $resultado['mensaje'], 'productos' => []]]);
            }

            return back()->with('assistant_answer', $resultado['mensaje']);
        }

        if ($usuario instanceof User && str_contains($consulta, 'pedido') && $this->autorizacion->allowsGlobal($usuario, 'gestion.pedidos.consultar')) {
            $resultado = ['mensaje' => 'Este perfil no tiene habilitado el resumen interno de pedidos.', 'datos' => []];
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'respuesta' => ['mensaje' => $resultado['mensaje'], 'productos' => []]]);
            }

            return back()->with('assistant_answer', $resultado['mensaje']);
        }

        if ($usuario instanceof User && str_contains($consulta, 'pedido') && $this->autorizacion->allows($usuario, 'gestion.pedidos.consultar') && ! $this->autorizacion->allowsGlobal($usuario, 'gestion.pedidos.consultar')) {
            return $this->privateAsk($request);
        }

        if ($usuario instanceof User && str_contains($consulta, 'venta') && $this->autorizacion->allows($usuario, 'gestion.ventas.consultar')) {
            return $this->privateAsk($request);
        }

        if (! $usuario instanceof User && str_contains($consulta, 'pedido')) {
            $resultado = ['mensaje' => 'Inicia sesion para consultar tus pedidos.', 'datos' => []];
        } else {
            $resultado = $this->asistente->responderPublico(
                (string) $request->validated('consulta'),
                $request->historial(),
                $request->session()->get($this->claveSesion(false, $usuario).'.criterios', []),
            );
        }

        return $this->entregar($request, $resultado, false);
    }

    public function privateAsk(AsistenteRequest $request): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);
        $resultado = $this->asistente->responderPrivado(
            $usuario,
            (string) $request->validated('consulta'),
            $request->historial(),
            $request->session()->get($this->claveSesion(true, $usuario).'.criterios', []),
        );

        return $this->entregar($request, $resultado, true);
    }

    public function reiniciar(Request $request): RedirectResponse
    {
        $privado = $request->routeIs('assistant.private.reset');
        $request->session()->forget($this->claveSesion($privado, $request->user()));

        return redirect()->route($privado ? 'assistant.private' : 'assistant');
    }

    /** @param array<string, mixed> $resultado */
    private function entregar(AsistenteRequest $request, array $resultado, bool $privado): JsonResponse|RedirectResponse
    {
        $clave = $this->claveSesion($privado, $request->user());
        $estado = $request->session()->get($clave, []);
        $productos = $resultado['productos'] ?? $resultado['datos']['productos'] ?? [];
        $historial = $estado['historial'] ?? [];
        $historial[] = ['rol' => 'user', 'texto' => (string) $request->validated('consulta')];
        $historial[] = ['rol' => 'bot', 'texto' => $resultado['mensaje'], 'productos' => $productos];
        $request->session()->put($clave, [
            'criterios' => $resultado['criterios'] ?? ($estado['criterios'] ?? []),
            'historial' => array_slice($historial, -20),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'respuesta' => $resultado]);
        }

        return back()->with('assistant_answer', $resultado['mensaje']);
    }

    private function claveSesion(bool $privado, ?User $usuario): string
    {
        return $privado ? 'asistente.privado.'.($usuario?->getAuthIdentifier() ?? 'invitado') : 'asistente.publico';
    }

    public function legacyAsk(AsistenteRequest $request): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        if ($usuario instanceof User && str_contains(mb_strtolower((string) $request->validated('consulta')), 'pedido') && $this->autorizacion->allowsGlobal($usuario, 'gestion.pedidos.consultar')) {
            $resultado = ['mensaje' => 'Este perfil no tiene habilitado el resumen interno de pedidos.', 'datos' => []];
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'respuesta' => ['mensaje' => $resultado['mensaje'], 'productos' => []]]);
            }

            return back()->with('assistant_answer', $resultado['mensaje']);
        }

        if ($usuario instanceof User) {
            return $this->privateAsk($request);
        }

        return $this->ask($request);
    }
}
