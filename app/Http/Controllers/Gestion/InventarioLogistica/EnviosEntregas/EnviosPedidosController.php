<?php

namespace App\Http\Controllers\Gestion\InventarioLogistica\EnviosEntregas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas\ActualizarDatosEnvioPedidoRequest;
use App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas\ActualizarEstadoEnvioPedidoRequest;
use App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas\ListadoEnviosPedidosRequest;
use App\Http\Requests\Gestion\InventarioLogistica\EnviosEntregas\RevisarDireccionEnvioRequest;
use App\Models\Comercio\EnvioPedido;
use App\Servicios\Compartidos\Auditoria\RegistradorAuditoria;
use App\Servicios\Compartidos\Exportacion\ExportadorTabular;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Gestion\InventarioLogistica\EnviosEntregas\ServicioEnviosPedidos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Define la responsabilidad de la clase EnviosPedidosController dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
final class EnviosPedidosController extends Controller
{
    /**
     * Inicializa la instancia con las dependencias y el estado requeridos.
     *
     * @param  mixed  $envios  Parámetro recibido por la operación.
     * @param  mixed  $autorizacion  Parámetro recibido por la operación.
     * @return mixed Resultado de la operación.
     */
    public function __construct(private readonly ServicioEnviosPedidos $envios, private readonly ServicioAutorizacion $autorizacion) {}

    /**
     * Ejecuta la operación mostrar definida por la clase EnviosPedidosController.
     *
     * @param  mixed  $solicitud  Parámetro recibido por la operación.
     * @return View Resultado de la operación.
     */
    public function mostrar(ListadoEnviosPedidosRequest $solicitud): View
    {
        // Devuelve la vista con los datos preparados por el controlador.
        return view(
            'gestion.inventario-logistica.envios-entregas.envios.listar',
            // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
            $this->envios->listar($solicitud->user(), $solicitud->validated()),
        );
    }

    /**
     * Actualiza la información existente con los datos recibidos.
     *
     * @param  mixed  $solicitud  Parámetro recibido por la operación.
     * @param  mixed  $envioPedido  Parámetro recibido por la operación.
     * @return RedirectResponse Resultado de la operación.
     */
    public function actualizarEstado(ActualizarEstadoEnvioPedidoRequest $solicitud, EnvioPedido $envioPedido): RedirectResponse
    {
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $this->envios->actualizarEstado($envioPedido, $solicitud->validated(), $solicitud->user(), $solicitud->ip(), $solicitud->permisoEdicion());

        // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
        return back()->with('status', 'Estado de envío actualizado y evento registrado.');
    }

    /**
     * Recupera y presenta el detalle de la información solicitada.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @param  mixed  $envio  Parámetro recibido por la operación.
     * @return View Resultado de la operación.
     */
    public function detalle(Request $request, EnvioPedido $envio): View
    {
        $desdePedidos = $request->routeIs('management.orders.shipment.edit');
        $permisoConsulta = $desdePedidos ? 'gestion.pedidos.actualizar' : 'gestion.inventario.consultar';
        $sedesAutorizadas = $this->autorizacion->authorizedSiteIds($request->user(), $permisoConsulta);
        abort_unless(in_array((int) $envio->sede_id, $sedesAutorizadas, true), 404);

        $permisoEdicion = $desdePedidos ? 'gestion.pedidos.actualizar' : 'gestion.inventario.ajustar';
        $puedeEditar = in_array((int) $envio->sede_id, $this->autorizacion->authorizedSiteIds($request->user(), $permisoEdicion), true);
        $envio->load([
            'pedido:id,estado,canal,usuario_id,direccion_entrega_snapshot,cliente_invitado_telefono,cliente_invitado_correo',
            'pedido.user:id,correo', 'almacen.sede',
            'eventos' => static fn ($query) => $query->orderByDesc('ocurrido_en')->orderByDesc('id'),
        ]);
        $direccion = $envio->direccionOperativa($envio->pedido);
        $direccion['telefono'] ??= $envio->pedido?->cliente_invitado_telefono;
        $puedeRevisarDireccion = $puedeEditar && $this->envios->permiteRevisarDireccion($envio, $envio->pedido);
        $estadosOperativos = $puedeEditar ? $this->envios->estadosOperativos($envio, $envio->pedido) : [];

        return view('gestion.inventario-logistica.envios-entregas.envios.detalle', compact(
            'envio', 'desdePedidos', 'puedeEditar', 'direccion', 'puedeRevisarDireccion', 'estadosOperativos',
        ));
    }

    public function revisarDireccion(RevisarDireccionEnvioRequest $solicitud, EnvioPedido $envio): RedirectResponse
    {
        $this->envios->revisarDireccion($envio, $solicitud->validated(), $solicitud->user(), $solicitud->permisoEdicion(), $solicitud->ip());

        return back()->with('status', 'Revisión de dirección registrada.');
    }

    public function actualizarDatos(ActualizarDatosEnvioPedidoRequest $solicitud, EnvioPedido $envio): RedirectResponse
    {
        $this->envios->actualizarDatos($envio, $solicitud->validated(), $solicitud->user(), $solicitud->permisoEdicion(), $solicitud->ip());

        $rutaDetalle = $solicitud->routeIs('management.orders.shipment.update')
            ? 'management.orders.shipment.edit'
            : 'management.inventory.preview.shipments.show';

        return redirect()->route($rutaDetalle, $envio)->with('status', 'Datos de envío guardados.');
    }

    /**
     * Genera la salida exportable de la información disponible.
     *
     * @param  mixed  $solicitud  Parámetro recibido por la operación.
     * @param  mixed  $exporter  Parámetro recibido por la operación.
     * @param  mixed  $audit  Parámetro recibido por la operación.
     * @param  mixed  $format  Parámetro recibido por la operación.
     * @return Response|StreamedResponse Resultado de la operación.
     */
    public function exportar(ListadoEnviosPedidosRequest $solicitud, ExportadorTabular $exporter, RegistradorAuditoria $audit, string $format = 'csv'): Response|StreamedResponse
    {
        // Detiene la solicitud si se cumple la validacion de seguridad indicada.
        abort_unless(in_array($format, ['csv', 'excel', 'pdf'], true), 422, 'Formato de exportación no permitido.');
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $records = $this->envios->consultaExportacion($solicitud->user(), $solicitud->validated())->get();
        $rows = $records->map(static fn ($envio): array => [$envio->codigo, $envio->pedido_id, $envio->almacen?->nombre, $envio->almacen?->sede?->nombre, $envio->transportista, $envio->servicio, $envio->numero_seguimiento, $envio->estado, $envio->ultimoEvento?->ocurrido_en?->toDateTimeString()])->all();
        // Guarda en $response el resultado necesario para continuar esta operacion.
        $response = $exporter->download($format, 'envios-pedidos', ['Código', 'Pedido', 'Almacén', 'Sede', 'Transportista', 'Servicio', 'Seguimiento', 'Estado', 'Último evento'], $rows, [
            'title' => 'REPORTE DE ENVÍOS Y ENTREGAS', 'module' => 'Inventario y Logística', 'report_name' => 'Envíos de pedidos', 'generated_by' => (string) $solicitud->user()->nombre,
            'indicators' => [['label' => 'Envíos incluidos', 'value' => count($rows)]], 'column_types' => ['text', 'integer', 'text', 'text', 'text', 'text', 'text', 'text', 'datetime'],
        ]);
        $audit->record($solicitud->user()->getKey(), 'exportar', 'envios_pedidos', null, null, ['formato' => $format, 'cantidad' => count($rows)], $solicitud->ip());

        return $response;
    }
}
