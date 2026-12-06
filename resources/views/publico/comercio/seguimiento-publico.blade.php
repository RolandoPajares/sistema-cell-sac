@extends('layouts.tienda.principal')

@section('title', 'Seguimiento de pedido')
@section('body_class', 'pagina-seguimiento')

@php
    $email = $order?->user?->correo ?: $order?->cliente_invitado_correo;
    $shipment = $order?->relationLoaded('shipment') ? $order->getRelation('shipment') : null;
    $events = $shipment?->eventos ?? collect();
    $status = $shipment?->estado ?: $order?->estado;
    $trackingCode = $shipment?->numero_seguimiento ?: $shipment?->codigo;
    $destination = collect($shipment?->destino_historico ?? [])->filter()->values()->implode(', ');
    $eventDate = static function (array $states) use ($events): ?string {
        return $events->first(fn ($event): bool => in_array(mb_strtolower((string) $event->estado), $states, true))?->ocurrido_en?->format('d M');
    };
    $steps = [
        ['label' => 'Confirmado', 'date' => $order?->creado_en?->format('d M')],
        ['label' => 'Pago verificado', 'date' => $eventDate(['pago_verificado', 'pagado'])],
        ['label' => 'En preparación', 'date' => $eventDate(['preparando', 'en_preparacion', 'en_proceso'])],
        ['label' => 'En camino', 'date' => $eventDate(['despachado', 'en_transito', 'enviado'])],
        ['label' => 'Entregado', 'date' => $shipment?->entregado_en?->format('d M') ?: $eventDate(['entregado'])],
    ];
    $normalizedStatus = mb_strtolower((string) $status);
    $activeStep = match (true) {
        in_array($normalizedStatus, ['entregado'], true) => 4,
        in_array($normalizedStatus, ['despachado', 'en_transito', 'enviado'], true) => 3,
        in_array($normalizedStatus, ['preparando', 'en_preparacion', 'en_proceso'], true) => 2,
        default => 1,
    };
@endphp

@section('content')
<section class="seguimiento-page container">
    <p class="seguimiento-breadcrumb">Inicio / Seguimiento de pedido</p>
    <header class="seguimiento-heading">
        <h1>¿Dónde está mi pedido?</h1>
        <p>Consulta el estado de tu compra de forma rápida y segura.</p>
    </header>
    <form class="seguimiento-search" method="post" action="{{ route('orders.tracking.search') }}">
        @csrf
        <label>Número de pedido<input name="numero_pedido" value="{{ old('numero_pedido') }}" placeholder="CELL-000125" required></label>
        <label>Correo electrónico<input type="email" name="correo" value="{{ old('correo') }}" placeholder="cliente@ejemplo.com" required></label>
        <button type="submit">Rastrear pedido</button>
        <p>No necesitas iniciar sesión para consultar tu pedido.</p>
    </form>
    @if ($errors->any())<div class="seguimiento-error" role="alert">{{ $errors->first() }}</div>@endif
    @if ($order)
    <section class="seguimiento-result" aria-labelledby="pedido-titulo">
        <header class="seguimiento-result-header">
            <div>
                <h2 id="pedido-titulo">Pedido #CELL-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</h2>
                <p>Fecha estimada de entrega: {{ $shipment?->estimado_entrega_en?->format('d/m/Y') ?: '—' }}</p>
            </div><span class="seguimiento-badge">{{ $status ?: '—' }}</span>
        </header>
        <div class="seguimiento-steps" style="--seguimiento-progreso: {{ $activeStep * 20 }}%">@foreach ($steps as $index => $step)<div class="seguimiento-step {{ $index <= $activeStep ? 'is-active' : '' }}"><span class="seguimiento-step-icon">{{ $index < $activeStep || $normalizedStatus === 'entregado' ? '✓' : ($index === $activeStep ? '→' : '○') }}</span><strong>{{ $step['label'] }}</strong><small>{{ $step['date'] ?: 'Pendiente' }}</small></div>@endforeach</div>
    </section>
    <div class="seguimiento-info-grid">
        <article>
            <h3>Historial de seguimiento</h3>
            @forelse ($events as $event)
                <p class="{{ $loop->first ? 'is-current' : '' }}">{{ $loop->first ? '•' : '✓' }} {{ $event->descripcion ?: $event->estado }} — {{ $event->ocurrido_en?->format('d/m/Y H:i') ?: '—' }}</p>
            @empty
                <p class="is-current">• Sin eventos registrados</p>
            @endforelse
        </article>
        <article>
            <h3>Información de envío</h3>
            <p><strong>Transportista:</strong> {{ $shipment?->transportista ?: '—' }}</p>
            <p><strong>Correo:</strong> {{ $email }}</p>
            <p><strong>Código:</strong> {{ $trackingCode ?: '—' }}</p>
            <p><strong>Destino:</strong> {{ $destination ?: '—' }}</p>
        </article>
        <article>
            <h3>Resumen de compra</h3>
            <p>{{ $order->details->first()?->product?->nombre ?: 'Productos de tu pedido' }}</p>
            <p>Cantidad: {{ $order->details->sum('cantidad') }} unidad(es)</p>
            <p>Total: S/ {{ number_format((float) $order->total, 2) }}</p>
        </article>
    </div>
    @endif
</section>
@endsection
