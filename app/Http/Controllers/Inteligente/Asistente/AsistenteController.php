<?php

namespace App\Http\Controllers\Inteligente\Asistente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inteligente\Asistente\AsistenteRequest;
use App\Models\User;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Inteligente\ServicioAsistenteContextual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Controla las entradas HTTP de los asistentes público y privado. */
final class AsistenteController extends Controller
{
    public function __construct(private readonly ServicioAsistenteContextual $asistente, private readonly ServicioAutorizacion $autorizacion) {}

    public function index(): View
    {
        return view('inteligente.asistente.panel', [
            'assistantEndpoint' => request()->routeIs('assistant.private') ? route('assistant.private.ask') : route('assistant.ask'),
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
            $resultado = $this->asistente->responderPublico((string) $request->validated('consulta'), $request->historial());
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'respuesta' => ['mensaje' => $resultado['mensaje'], 'productos' => $resultado['datos']['productos'] ?? []]]);
        }

        return back()->with('assistant_answer', $resultado['mensaje']);
    }

    public function privateAsk(AsistenteRequest $request): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);
        $resultado = $this->asistente->responderPrivado($usuario, (string) $request->validated('consulta'), $request->historial());
        if ($request->expectsJson()) {
            // tambien se mandan los productos para que el mini chat los muestre como enlaces
            return response()->json(['ok' => true, 'respuesta' => ['mensaje' => $resultado['mensaje'], 'productos' => $resultado['datos']['productos'] ?? [], 'datos' => $resultado['datos']]]);
        }

        return back()->with('assistant_answer', $resultado['mensaje']);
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
