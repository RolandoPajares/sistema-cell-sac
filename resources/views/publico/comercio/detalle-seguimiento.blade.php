@php
    $correo = $order->cliente_invitado_correo ?: $order->user?->correo;
    $envio = $order->relationLoaded('shipment') ? $order->shipment : null;
    $eventos = $envio?->relationLoaded('eventos') ? $envio->eventos : collect();
    $pagos = $order->relationLoaded('payments') ? $order->payments : collect();
    $cobros = $pagos->where('tipo', 'cobro')->where('estado', 'registrado')->where('moneda', 'PEN');
    $importePagado = round($cobros->sum('importe'), 2);
    $pagoConfirmado = $importePagado > 0 && $importePagado >= (float) $order->total;
    $estadoPago = match (true) {
        $pagoConfirmado => 'Pago confirmado',
        $importePagado > 0 => 'Pago parcial registrado',
        $pagos->contains('estado', 'pendiente') => 'Pago pendiente de confirmación',
        $pagos->contains('estado', 'rechazado') => 'Pago rechazado',
        default => 'Pago por coordinar',
    };
    $estadoEnvio = match (true) {
        $order->estado === 'Cancelado', $envio?->estado === 'cancelado' => 'Cancelado',
        $envio?->estado === 'entregado', $order->estado === 'Entregado' => 'Entregado',
        $envio?->estado === 'incidencia' => 'Incidencia en el envío',
        in_array($envio?->estado, ['despachado', 'en_transito'], true), $order->estado === 'Enviado' => 'En camino',
        $envio?->estado === 'preparando', $order->estado === 'En proceso' => 'En preparación',
        default => 'Por preparar',
    };
    $direccion = $envio?->direccionOperativa($order) ?? $order->direccion_entrega_snapshot ?? [];
    $entregaHistorica = $estadoEnvio === 'Entregado' && $envio?->entregado_en === null;
    $preparacion = $eventos->firstWhere('estado', 'preparando')?->ocurrido_en;
    $pasos = [
        ['nombre' => 'Pedido registrado', 'hecho' => true, 'fecha' => $order->creado_en],
        ['nombre' => 'Pago confirmado', 'hecho' => $pagoConfirmado, 'fecha' => $cobros->sortByDesc('fecha_pago')->first()?->fecha_pago],
        ['nombre' => 'En preparación', 'hecho' => $preparacion !== null || (! $entregaHistorica && in_array($estadoEnvio, ['En preparación', 'En camino', 'Entregado'], true)), 'fecha' => $preparacion],
        ['nombre' => 'En camino', 'hecho' => $envio?->despachado_en !== null || (! $entregaHistorica && in_array($estadoEnvio, ['En camino', 'Entregado'], true)), 'fecha' => $envio?->despachado_en],
        ['nombre' => 'Entregado', 'hecho' => $estadoEnvio === 'Entregado', 'fecha' => $envio?->entregado_en],
    ];
@endphp

<section class="seguimiento-result" aria-labelledby="pedido-titulo">
    <header class="seguimiento-result-header">
        <div>
            <h2 id="pedido-titulo">Pedido {{ $order->numeroPublico() }}</h2>
            <p>Registrado el {{ $order->creado_en?->format('d/m/Y H:i') ?? '—' }}</p>
            @if ($detallePrivado && $order->cliente_invitado_nombre)
                <p>{{ $order->cliente_invitado_nombre }}</p>
            @endif
        </div>
        <span class="seguimiento-badge {{ $pagoConfirmado ? '' : 'seguimiento-badge--pendiente' }}">{{ $estadoPago }}</span>
    </header>

    <ol class="seguimiento-steps" aria-label="Avance del pedido">
        @foreach ($pasos as $paso)
            <li class="seguimiento-step {{ $paso['hecho'] ? 'is-active' : '' }}">
                <span class="seguimiento-step-icon" aria-hidden="true">{{ $paso['hecho'] ? '✓' : '○' }}</span>
                <strong>{{ $paso['nombre'] }}</strong>
                <small>{{ $paso['hecho'] ? ($paso['fecha']?->format('d/m/Y') ?? 'Completado') : 'Pendiente' }}</small>
            </li>
        @endforeach
    </ol>
</section>

<div class="seguimiento-info-grid">
    <article>
        <h3>Datos para rastrear tu pedido</h3>
        <dl>
            <dt>Número de pedido</dt><dd>{{ $order->numeroPublico() }}</dd>
            <dt>Correo de la compra</dt><dd>{{ $correo ?: 'Sin correo registrado' }}</dd>
        </dl>
        @if ($detallePrivado)
            <a href="{{ route('orders.tracking.index') }}">Abrir buscador de pedidos</a>
        @endif
    </article>
    <article>
        <h3>Información de envío</h3>
        <dl>
            <dt>Estado</dt><dd>{{ $estadoEnvio }}</dd>
            @if ($entregaHistorica)
                <dt>Fecha de entrega</dt><dd>El pedido figura entregado en el registro anterior. La fecha de entrega no está disponible.</dd>
            @elseif (data_get($envio?->destino_historico, 'revision_direccion') === 'por_corregir' && in_array($estadoEnvio, ['Por preparar', 'En preparación'], true))
                <dt>Dirección pendiente de confirmar</dt><dd>La tienda necesita revisar los datos antes de despachar.</dd>
            @endif
            <dt>Transportista</dt><dd>{{ $envio?->transportista ?: 'Por asignar' }}</dd>
            <dt>Guía del transportista</dt><dd>{{ $envio?->numero_seguimiento ?: 'Por asignar' }}</dd>
            @if ($envio?->servicio)
                <dt>Servicio de entrega</dt><dd>{{ $envio->servicio }}</dd>
            @endif
            @if ($envio?->codigo)
                <dt>Código interno de envío</dt><dd>{{ $envio->codigo }}</dd>
            @endif
            @if ($envio?->estimado_entrega_en)
                <dt>Entrega estimada</dt><dd>{{ $envio->estimado_entrega_en->format('d/m/Y') }}</dd>
            @endif
            @if ($detallePrivado)
                <dt>Dirección de entrega</dt><dd>{{ $direccion['direccion'] ?? 'Por coordinar' }}</dd>
                @php($ubicacion = implode(', ', array_filter([$direccion['distrito'] ?? null, $direccion['provincia'] ?? null, $direccion['departamento'] ?? null])))
                @if ($ubicacion !== '')
                    <dt>Ubicación de entrega</dt><dd>{{ $ubicacion }}</dd>
                @endif
                @if (! empty($direccion['referencia']))
                    <dt>Referencia de entrega</dt><dd>{{ $direccion['referencia'] }}</dd>
                @endif
            @endif
        </dl>
    </article>
    <article>
        <h3>Historial de envío</h3>
        @forelse ($eventos as $evento)
            <p @class(['is-current' => $loop->first])>
                <strong>{{ $evento->descripcion ?: ucfirst(str_replace('_', ' ', $evento->estado)) }}</strong>
                @if ($evento->ocurrido_en)
                    <br><time datetime="{{ $evento->ocurrido_en->toAtomString() }}">{{ $evento->ocurrido_en->format('d/m/Y H:i') }}</time>
                @endif
            </p>
        @empty
            <p>El historial se actualizará cuando se registre el primer movimiento del envío.</p>
        @endforelse
    </article>
</div>

<section class="seguimiento-result seguimiento-compra" aria-labelledby="compra-titulo">
    <h2 id="compra-titulo">Productos de tu pedido</h2>
    @forelse ($order->details as $linea)
        <div class="seguimiento-linea">
            <span>{{ $linea->product?->nombre ?: 'Producto no disponible' }} × {{ $linea->cantidad }}</span>
            <strong>S/ {{ number_format((float) $linea->precio_unitario * (int) $linea->cantidad, 2) }}</strong>
        </div>
    @empty
        <p>El pedido aún no tiene productos registrados.</p>
    @endforelse
    @if ((float) $order->descuento > 0)
        <div class="seguimiento-linea"><span>Descuento</span><strong>−S/ {{ number_format((float) $order->descuento, 2) }}</strong></div>
    @endif
    <div class="seguimiento-linea seguimiento-total"><span>Total del pedido</span><strong>S/ {{ number_format((float) $order->total, 2) }}</strong></div>
</section>
