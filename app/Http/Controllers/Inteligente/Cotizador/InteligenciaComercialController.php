<?php

namespace App\Http\Controllers\Inteligente\Cotizador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inteligente\Cotizador\OptimizadorInteligenteRequest;
use App\Models\Clientes\Cliente;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Gestion\InventarioLogistica\Productos\ServicioPreciosMayoristas;
use App\Servicios\Inteligente\ServicioInteligenciaComercial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Define la responsabilidad de la clase InteligenciaComercialController dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class InteligenciaComercialController extends Controller
{
    /**
     * Inicializa la instancia con las dependencias y el estado requeridos.
     *
     * @param  mixed  $servicioInteligencia  Parámetro recibido por la operación.
     * @return mixed Resultado de la operación.
     */
    public function __construct(private readonly ServicioInteligenciaComercial $servicioInteligencia) {}

    /**
     * Ejecuta la operación optimizer definida por la clase InteligenciaComercialController.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @return View Resultado de la operación.
     */
    public function optimizer(OptimizadorInteligenteRequest $request): View
    {
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $budget = (float) ($request->validated('presupuesto') ?? 0);
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $goal = (string) ($request->validated('objetivo') ?? 'variety');

        // Devuelve la vista 'inteligente.cotizador.formulario' con los datos preparados por este controlador.
        return view('inteligente.cotizador.formulario', [
            'budget' => $budget,
            'goal' => $goal,
            'proposal' => $budget > 0 ? $this->servicioInteligencia->optimizar($budget, $goal) : null,
        ]);
    }

    /**
     * Ejecuta la operación wholesale definida por la clase InteligenciaComercialController.
     *
     * @return View Resultado de la operación.
     */
    public function wholesale(Request $request, ServicioAutorizacion $autorizacion, ServicioPreciosMayoristas $precios): View
    {
        $usuario = $request->user();
        abort_unless($usuario !== null, 403);
        $autorizacion->assertAllowed($usuario, 'gestion.cotizaciones.consultar');

        $perfiles = Cliente::query()->whereBelongsTo($usuario, 'user')->where('tipo', 'mayorista');
        $requiereHabilitacion = (clone $perfiles)->where('activo', false)->exists();
        $empresasPropias = $perfiles->where('activo', true)
            ->whereHas('empresa', fn ($empresa) => $empresa->where('activo', true))->pluck('empresa_id');
        $sedesGestion = $autorizacion->authorizedSiteIds($usuario, 'gestion.cotizaciones.consultar');
        $empresasGestion = DB::table('sedes')->join('empresas', 'empresas.id', '=', 'sedes.empresa_id')
            ->whereIn('sedes.id', $sedesGestion)->where('sedes.activa', true)->where('empresas.activo', true)
            ->pluck('sedes.empresa_id');
        $empresas = $empresasPropias->merge($empresasGestion)->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $productos = $this->servicioInteligencia->productosMayoristas($empresas);
        $rutaCotizacion = $empresas !== [] ? route('quotations.index') : null;

        return view('inteligente.cotizador.resumen', [
            'products' => $productos,
            'preciosCotizacion' => $precios->preciosCotizables($productos),
            'rutaCotizacion' => $rutaCotizacion,
            'requiereHabilitacion' => $requiereHabilitacion,
            'benefits' => [
                ['icon' => 'bi-cash-stack', 'label' => 'Precios para empresas'],
                ['icon' => 'bi-box-seam', 'label' => 'Stock consultable'],
                ['icon' => 'bi-headset', 'label' => 'Atención personalizada'],
                ['icon' => 'bi-truck', 'label' => 'Envíos seguros'],
            ],
        ]);
    }
}
