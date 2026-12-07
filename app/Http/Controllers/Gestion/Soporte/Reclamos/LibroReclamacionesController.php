<?php

namespace App\Http\Controllers\Gestion\Soporte\Reclamos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gestion\Soporte\Reclamos\ResponderReclamacionRequest;
use App\Models\Comercio\Reclamacion;
use App\Models\Comercio\ReclamacionHistorial;
use App\Models\Comercio\ReclamacionRespuesta;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class LibroReclamacionesController extends Controller
{
    public function index(Request $request, ServicioAutorizacion $autorizacion): View
    {
        $sedes = $autorizacion->authorizedSiteIds($request->user(), 'gestion.soporte.consultar');
        $query = Reclamacion::query()->whereIn('sede_id', $sedes)->when($request->filled('buscar'), function ($q) use ($request): void {
            $like = '%'.$request->string('buscar')->toString().'%';
            $q->where(fn ($n) => $n->where('codigo', 'like', $like)->orWhere('nombres_apellidos', 'like', $like));
        })->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->string('estado')))->latest('registrado_en');

        return view('gestion.reclamaciones.listar', ['reclamaciones' => $query->paginate(15)->withQueryString(), 'buscar' => $request->string('buscar')->toString(), 'estado' => $request->string('estado')->toString()]);
    }

    public function show(Request $request, Reclamacion $reclamacion, ServicioAutorizacion $autorizacion): View
    {
        $this->authorizeRecord($request, $reclamacion, $autorizacion);

        return view('gestion.reclamaciones.ver', ['reclamacion' => $reclamacion->load(['respuestas.usuario', 'historial.usuario'])]);
    }

    public function respond(ResponderReclamacionRequest $request, Reclamacion $reclamacion, ServicioAutorizacion $autorizacion): RedirectResponse
    {
        $this->authorizeRecord($request, $reclamacion, $autorizacion);
        abort_if($reclamacion->estado === 'respondida', 409, 'La reclamación ya fue respondida.');
        $comunicada = $request->boolean('comunicada');
        DB::transaction(function () use ($request, $reclamacion, $comunicada): void {
            $reclamacion->refresh();
            abort_if($reclamacion->estado === 'respondida', 409, 'La reclamación ya fue respondida.');
            ReclamacionRespuesta::query()->create([
                'reclamacion_id' => $reclamacion->id, 'usuario_id' => $request->user()->id,
                'respuesta' => $request->validated('respuesta'), 'acciones_adoptadas' => $request->validated('acciones_adoptadas'),
                'respondida_en' => now(), 'comunicada_en' => $comunicada ? now() : null,
            ]);
            $anterior = $reclamacion->estado;
            $reclamacion->update(['estado' => $comunicada ? 'respondida' : 'en_atencion']);
            ReclamacionHistorial::query()->create(['reclamacion_id' => $reclamacion->id, 'usuario_id' => $request->user()->id, 'accion' => 'respuesta_registrada', 'estado_anterior' => $anterior, 'estado_nuevo' => $reclamacion->estado]);
        }, 3);

        return redirect()->route('management.claims.show', $reclamacion)->with('status', 'Respuesta registrada.');
    }

    private function authorizeRecord(Request $request, Reclamacion $reclamacion, ServicioAutorizacion $autorizacion): void
    {
        abort_unless($autorizacion->allowsRecord($request->user(), 'gestion.soporte.consultar', (int) $reclamacion->empresa_id, (int) $reclamacion->sede_id), 403);
    }
}
