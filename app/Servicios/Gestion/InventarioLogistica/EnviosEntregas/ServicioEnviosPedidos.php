<?php

namespace App\Servicios\Gestion\InventarioLogistica\EnviosEntregas;

use App\Models\Comercio\EnvioPedido;
use App\Models\Comercio\EventoEnvioPedido;
use App\Models\Comercio\Pedido;
use App\Models\User;
use App\Servicios\Compartidos\Auditoria\RegistradorAuditoria;
use App\Servicios\Compartidos\Seguridad\ServicioAutorizacion;
use App\Servicios\Publico\Comercio\ServicioMercadoPago;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Define la responsabilidad de la clase ServicioEnviosPedidos dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
final class ServicioEnviosPedidos
{
    /** @var array<string, list<string>> */
    private const TRANSICIONES_PERMITIDAS = [
        'pendiente' => ['pendiente', 'preparando', 'despachado', 'incidencia', 'cancelado'],
        'preparando' => ['preparando', 'despachado', 'incidencia', 'cancelado'],
        'despachado' => ['despachado', 'en_transito', 'entregado', 'incidencia'],
        'en_transito' => ['en_transito', 'entregado', 'incidencia'],
        'incidencia' => ['incidencia', 'preparando', 'en_transito', 'cancelado'],
        'entregado' => ['entregado'],
        'cancelado' => ['cancelado'],
    ];

    /**
     * Inicializa la instancia con las dependencias y el estado requeridos.
     *
     * @return mixed Resultado de la operación.
     */
    public function __construct(
        private readonly ServicioAutorizacion $autorizacion,
        private readonly RegistradorAuditoria $auditoria,
    ) {}

    /** @param array{transportista:string,numero_seguimiento?:?string,servicio?:?string,estimado_entrega_en?:?string} $datos */
    public function actualizarDatos(EnvioPedido $envio, array $datos, User $usuario, string $permiso, ?string $ip): void
    {
        $sedes = $this->autorizacion->authorizedSiteIds($usuario, $permiso);
        $datos = array_intersect_key($datos, array_flip(['transportista', 'numero_seguimiento', 'servicio', 'estimado_entrega_en']));

        DB::transaction(function () use ($envio, $datos, $usuario, $ip, $sedes): void {
            $envio = EnvioPedido::query()->whereKey($envio->getKey())->whereIn('sede_id', $sedes)->lockForUpdate()->first();
            abort_if($envio === null, 403);
            $campos = array_keys($datos);
            $antes = $envio->only($campos);
            $envio->fill($datos);
            if ($envio->despachado_en !== null && filled($envio->getOriginal('numero_seguimiento')) && blank($envio->numero_seguimiento)) {
                throw ValidationException::withMessages(['numero_seguimiento' => 'Conserva una guía o referencia para el envío despachado.']);
            }

            if (! $envio->isDirty()) {
                return;
            }

            $envio->save();
            $envio->eventos()->create([
                'estado' => $envio->estado,
                'descripcion' => 'Datos del transportista actualizados.',
                'fuente' => 'admin',
                'ocurrido_en' => now(),
                'datos_seguros' => ['origen' => 'panel_administrativo'],
            ]);
            $this->auditoria->record($usuario->getKey(), 'shipment.details_updated', 'envios_pedidos', $envio->getKey(), $antes, $envio->only($campos), $ip,
                scope: ['empresa_id' => (int) $envio->empresa_id, 'sede_id' => (int) $envio->sede_id]);
        }, 3);
    }

    /** @param array<string, string|null> $datos */
    public function revisarDireccion(EnvioPedido $envio, array $datos, User $usuario, string $permiso, ?string $ip): void
    {
        $sedes = $this->autorizacion->authorizedSiteIds($usuario, $permiso);

        DB::transaction(function () use ($envio, $datos, $usuario, $ip, $sedes): void {
            $pedido = Pedido::query()->whereKey($envio->pedido_id)->lockForUpdate()->first();
            $envio = EnvioPedido::query()->whereKey($envio->getKey())->whereIn('sede_id', $sedes)->lockForUpdate()->first();
            abort_if($envio === null, 403);
            if (! $this->permiteRevisarDireccion($envio, $pedido)) {
                throw ValidationException::withMessages(['direccion' => 'La dirección solo se puede corregir antes del despacho.']);
            }

            $antes = $envio->destino_historico ?? [];
            $campos = array_intersect_key($datos, array_flip(EnvioPedido::CAMPOS_DESTINO));
            $revision = $datos['revision_direccion'];
            $destino = array_replace($antes, $campos, ['revision_direccion' => $revision]);
            if ($destino === $antes) {
                return;
            }

            $envio->update(['destino_historico' => $destino]);
            $envio->eventos()->create([
                'estado' => $envio->estado,
                'descripcion' => $revision === 'confirmada' ? 'Dirección confirmada por la tienda.' : 'La tienda necesita confirmar los datos de entrega.',
                'fuente' => 'admin',
                'ocurrido_en' => now(),
                'datos_seguros' => ['revision_direccion' => $revision],
            ]);
            $this->auditoria->record($usuario->getKey(), 'shipment.address_reviewed', 'envios_pedidos', $envio->getKey(),
                ['revision_direccion' => $antes['revision_direccion'] ?? null], ['revision_direccion' => $revision], $ip);
        }, 3);
    }

    /** @return list<string> */
    public static function estados(): array
    {
        return array_keys(self::TRANSICIONES_PERMITIDAS);
    }

    public function permiteRevisarDireccion(EnvioPedido $envio, ?Pedido $pedido): bool
    {
        return $envio->despachado_en === null
            && in_array($envio->estado, ['pendiente', 'preparando', 'incidencia'], true)
            && ! in_array($pedido?->estado, ['Entregado', 'Cancelado'], true);
    }

    /** @return list<string> */
    public function estadosOperativos(EnvioPedido $envio, ?Pedido $pedido): array
    {
        if (in_array($pedido?->estado, ['Entregado', 'Cancelado'], true)) {
            return [];
        }

        $excluidos = [$envio->estado, 'pendiente',
            $envio->despachado_en === null ? 'en_transito' : 'preparando'];
        if ($pedido?->canal === 'ecommerce') {
            $excluidos[] = 'cancelado';
        }

        return array_values(array_diff(self::TRANSICIONES_PERMITIDAS[$envio->estado] ?? [], $excluidos));
    }

    /**
     * Actualiza el estado operativo y registra un evento sin duplicar notificaciones externas.
     *
     * @param  array{estado:string,descripcion?:string|null,identificador_externo?:string|null,ocurrido_en?:string|null,constancia_entrega?:string|null}  $datos
     */
    public function actualizarEstado(EnvioPedido $envio, array $datos, User $usuario, ?string $ip = null, string $permiso = 'gestion.inventario.ajustar'): EventoEnvioPedido
    {
        $sedes = $this->autorizacion->authorizedSiteIds($usuario, $permiso);
        abort_unless(in_array((int) $envio->sede_id, $sedes, true), 403);

        // Ejecuta los cambios dentro de una transaccion para evitar datos incompletos.
        // ORM: este servicio aplica ORM para consultar o modificar datos en la base de datos.
        return DB::transaction(function () use ($envio, $datos, $usuario, $ip, $sedes): EventoEnvioPedido {
            $pedido = Pedido::query()->whereKey($envio->pedido_id)->lockForUpdate()->first();
            // Prepara en $locked la consulta que obtiene o modifica los datos necesarios.
            $locked = EnvioPedido::query()->whereKey($envio->getKey())->whereIn('sede_id', $sedes)->lockForUpdate()->firstOrFail();
            $status = $datos['estado'];
            $source = 'admin';
            // Guarda en $externalId el resultado necesario para continuar la operacion.
            $externalId = $datos['identificador_externo'] ?? null;
            // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
            if ($externalId !== null) {
                // Prepara en $existing la consulta que obtiene o modifica los datos necesarios.
                $existing = EventoEnvioPedido::query()
                    ->where('envio_pedido_id', $locked->getKey())
                    ->where('fuente', $source)
                    ->where('identificador_externo', $externalId)
                    ->first();
                if ($existing !== null) {
                    if ($existing->estado !== $status) {
                        throw ValidationException::withMessages(['identificador_externo' => 'El identificador ya corresponde a otro estado del envío.']);
                    }

                    return $existing;
                }
            }

            abort_unless(in_array($status, self::TRANSICIONES_PERMITIDAS[(string) $locked->estado] ?? [], true), 409, 'La transiciÃ³n de estado del envÃ­o no estÃ¡ permitida.');
            // Detiene la operacion cuando la condicion de seguridad o negocio no se cumple.
            abort_if(in_array($locked->estado, ['entregado', 'cancelado'], true) && $locked->estado !== $status, 409, 'El envío ya se encuentra en un estado terminal.');
            // Guarda en $occurredAt el resultado necesario para continuar la operacion.
            $occurredAt = isset($datos['ocurrido_en']) ? Carbon::parse($datos['ocurrido_en']) : now();
            if (isset($datos['ocurrido_en']) && ($occurredAt->isFuture() || ($locked->creado_en !== null && $occurredAt->lt($locked->creado_en)))) {
                throw ValidationException::withMessages(['ocurrido_en' => 'Registra una fecha entre la creación del envío y el momento actual.']);
            }
            $constancia = trim($datos['constancia_entrega'] ?? '');
            $this->validarMovimiento($locked, $pedido, $status, $constancia, $occurredAt);
            // Guarda en $before el resultado necesario para continuar la operacion.
            $before = $locked->only(['estado', 'despachado_en', 'entregado_en']);
            $attributes = ['estado' => $status];
            // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
            if (in_array($status, ['despachado', 'en_transito'], true) && $locked->despachado_en === null) {
                $attributes['despachado_en'] = $occurredAt;
            }
            // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
            if ($status === 'entregado' && $locked->entregado_en === null) {
                $attributes['entregado_en'] = $occurredAt;
            }
            $locked->update($attributes);
            $estadoPedido = match ($status) {
                'preparando' => 'En proceso',
                'despachado', 'en_transito' => 'Enviado',
                'entregado' => 'Entregado',
                default => null,
            };
            if ($pedido?->canal === 'ecommerce' && $estadoPedido !== null && $pedido->estado !== $estadoPedido) {
                $estadoAnterior = $pedido->estado;
                $pedido->update(['estado' => $estadoPedido]);
                $this->auditoria->record($usuario->getKey(), 'order.status_changed', 'pedidos', $pedido->getKey(),
                    ['estado' => $estadoAnterior], ['estado' => $estadoPedido], $ip);
            }
            // Prepara en $event la consulta que obtiene o modifica los datos necesarios.
            $event = EventoEnvioPedido::query()->create([
                'envio_pedido_id' => $locked->getKey(),
                'estado' => $status,
                'descripcion' => $datos['descripcion'] ?? ($status === 'entregado' ? 'Entrega confirmada por la tienda.' : null),
                'fuente' => $source,
                'identificador_externo' => $externalId,
                'ocurrido_en' => $occurredAt,
                'datos_seguros' => $status === 'entregado'
                    ? ['origen' => 'panel_administrativo', 'constancia_entrega' => $constancia]
                    : ['origen' => 'panel_administrativo'],
            ]);
            $this->auditoria->record($usuario->getKey(), 'shipment.status_updated', 'envios_pedidos', $locked->getKey(), $before, $locked->only(['estado', 'despachado_en', 'entregado_en']), $ip, 'exito', $datos['descripcion'] ?? null, ['empresa_id' => (int) $locked->empresa_id, 'sede_id' => (int) $locked->sede_id]);

            return $event;
        }, 3);
    }

    private function validarMovimiento(EnvioPedido $envio, ?Pedido $pedido, string $estado, string $constancia, Carbon $fecha): void
    {
        if ($pedido?->canal === 'ecommerce') {
            if (in_array($pedido->estado, ['Entregado', 'Cancelado'], true)) {
                throw ValidationException::withMessages(['estado' => 'El pedido está cerrado.']);
            }
            if ($estado === 'despachado' && $envio->despachado_en === null) {
                if (data_get($envio->destino_historico, 'revision_direccion') !== 'confirmada'
                    || blank($envio->transportista) || blank($envio->numero_seguimiento)) {
                    throw ValidationException::withMessages(['estado' => 'Antes de despachar, confirma la dirección y registra el transportista y la guía o referencia.']);
                }
                $this->validarPagoParaDespacho($pedido);
            }
            if (($estado === 'en_transito' && $envio->despachado_en === null)
                || ($estado === 'preparando' && $envio->despachado_en !== null)) {
                throw ValidationException::withMessages(['estado' => 'La transición debe corresponder al despacho registrado.']);
            }
            if ($estado === 'cancelado') {
                throw ValidationException::withMessages(['estado' => 'Gestiona la cancelación desde Pedidos online.']);
            }
        }

        if ($estado === 'entregado' && ($envio->despachado_en === null || $fecha->lt($envio->despachado_en) || mb_strlen($constancia) < 5)) {
            throw ValidationException::withMessages(['constancia_entrega' => 'Registra un despacho previo y la referencia de la constancia de entrega.']);
        }
    }

    private function validarPagoParaDespacho(Pedido $pedido): void
    {
        $cobrosEnLinea = DB::table('pagos')->join('medios_pago', 'medios_pago.id', '=', 'pagos.medio_pago_id')
            ->where('pagos.pedido_id', $pedido->getKey())
            ->where('pagos.tipo', 'cobro')
            ->where('medios_pago.codigo', ServicioMercadoPago::CODIGO)
            ->pluck('pagos.estado');

        if ($cobrosEnLinea->isNotEmpty() && ! $cobrosEnLinea->contains('registrado')) {
            throw ValidationException::withMessages(['estado' => 'Espera la confirmación del pago en línea antes de despachar el pedido.']);
        }
    }

    /**
     * @param  array{buscar?:string|null,estado?:string|null,modalidad?:string|null}  $filtros
     * @return array{
     *     envios:LengthAwarePaginator,
     *     resumen:array{total:int,con_seguimiento:int,con_guia:int,modalidades:int},
     *     distribucion:array<int, array{estado:string,cantidad:int}>,
     *     estados:array<int,string>,
     *     modalidades:array<int,string>
     * }
     */
    public function listar(User $usuario, array $filtros): array
    {
        // Guarda en $sedesAutorizadas el resultado necesario para continuar la operacion.
        $sedesAutorizadas = $this->autorizacion->authorizedSiteIds($usuario, 'gestion.inventario.consultar');
        // Prepara en $consultaBase la consulta que obtiene o modifica los datos necesarios.
        $consultaBase = EnvioPedido::query();

        // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
        if ($sedesAutorizadas === []) {
            $consultaBase->whereRaw('1 = 0');
        } else {
            $consultaBase->whereIn('sede_id', $sedesAutorizadas);
        }

        // Guarda en $distribucion el resultado necesario para continuar la operacion.
        $distribucion = (clone $consultaBase)
            ->select('estado')
            ->selectRaw('COUNT(*) AS cantidad')
            ->groupBy('estado')
            ->orderBy('estado')
            ->get()
            ->map(static fn (EnvioPedido $envio): array => [
                'estado' => (string) $envio->estado,
                'cantidad' => (int) $envio->getAttribute('cantidad'),
            ])
            ->all();

        // Guarda en $consultaFiltrada el resultado necesario para continuar la operacion.
        $consultaFiltrada = clone $consultaBase;
        // Delega esta parte de la operacion al servicio o dependencia correspondiente.
        $this->aplicarFiltros($consultaFiltrada, $filtros);

        return [
            'envios' => $consultaFiltrada
                ->with(['almacen.sede', 'ultimoEvento'])
                ->orderByDesc('creado_en')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'resumen' => [
                'total' => (clone $consultaBase)->count(),
                'con_seguimiento' => (clone $consultaBase)
                    ->whereNotNull('numero_seguimiento')->where('numero_seguimiento', '<>', '')->count(),
                'con_guia' => (clone $consultaBase)->whereNotNull('guia_remision_id')->count(),
                'modalidades' => (clone $consultaBase)->distinct()->count('modalidad'),
            ],
            'distribucion' => $distribucion,
            'estados' => (clone $consultaBase)->distinct()->orderBy('estado')->pluck('estado')->all(),
            'modalidades' => (clone $consultaBase)->distinct()->orderBy('modalidad')->pluck('modalidad')->all(),
        ];
    }

    /** @return Builder<EnvioPedido> */
    public function consultaExportacion(User $usuario, array $filtros): Builder
    {
        // Guarda en $siteIds el resultado necesario para continuar la operacion.
        $siteIds = $this->autorizacion->authorizedSiteIds($usuario, 'gestion.inventario.exportar');
        // Prepara en $query la consulta que obtiene o modifica los datos necesarios.
        $query = EnvioPedido::query()->with(['almacen.sede', 'ultimoEvento']);
        // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
        if ($siteIds === []) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('sede_id', $siteIds);
        }
        // Delega esta parte de la operacion al servicio o dependencia correspondiente.
        $this->aplicarFiltros($query, $filtros);

        return $query->orderByDesc('creado_en')->orderByDesc('id');
    }

    /**
     * @param  Builder<EnvioPedido>  $consulta
     * @param  array{buscar?:string|null,estado?:string|null,modalidad?:string|null}  $filtros
     */
    private function aplicarFiltros(Builder $consulta, array $filtros): void
    {
        // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
        if (! empty($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }

        // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
        if (! empty($filtros['modalidad'])) {
            $consulta->where('modalidad', $filtros['modalidad']);
        }

        // Guarda en $termino el resultado necesario para continuar la operacion.
        $termino = trim((string) ($filtros['buscar'] ?? ''));
        // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
        if ($termino === '') {
            return;
        }

        // Guarda en $coincidencia el resultado necesario para continuar la operacion.
        $coincidencia = '%'.$termino.'%';
        $consulta->where(static function (Builder $consulta) use ($coincidencia, $termino): void {
            $consulta->where('codigo', 'like', $coincidencia)
                ->orWhere('transportista', 'like', $coincidencia)
                ->orWhere('servicio', 'like', $coincidencia)
                ->orWhere('numero_seguimiento', 'like', $coincidencia);

            // Comprueba la condicion indicada antes de ejecutar este bloque del servicio.
            if (ctype_digit($termino)) {
                $consulta->orWhere('pedido_id', (int) $termino);
            }
        });
    }
}
