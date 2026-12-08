@extends(($isPanel ?? false) ? 'layouts.panel.principal' : 'layouts.tienda.principal')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Pedido #'.$order->id)
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
<section class="{{ ($isPanel ?? false) ? 'admin-page' : 'container content-page' }}">
    <div class="admin-page-head">
        <div><span class="product-category">Pedido {{ $order->numeroPublico() }}</span>
            <h1>{{ $order->user?->nombre ?: ($order->cliente_invitado_nombre ?: 'Pedido registrado') }}</h1>
            <p>Estado actual: <strong>{{ $order->estado }}</strong></p>
        </div>
    </div>
    {{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
    @if ($isPanel ?? false)
    {{-- formulario que recopila datos y los envia a la ruta indicada. --}}
    <form
        method="post"
        action="{{ route('orders.status', $order) }}"
        class="inline-form form-card compact-form">
        {{-- proteccion CSRF que valida el origen del formulario. --}}
        @csrf
        {{-- metodo HTTP que permite simular PUT, PATCH o DELETE desde el formulario. --}}
        @method('PATCH')
        <label>
            Cambiar estado
            <select name="estado">
                @php
                    $estados = ['Pendiente', 'En proceso', 'Enviado', 'Entregado', 'Cancelado'];
                    if ($order->canal === 'ecommerce' && $order->relationLoaded('shipment') && $order->shipment) {
                        $estados = in_array($order->estado, ['Enviado', 'Entregado', 'Cancelado'], true)
                            ? [$order->estado]
                            : ['Pendiente', 'En proceso', 'Cancelado'];
                    }
                @endphp
                {{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                @foreach($estados as $state)
                <option value="{{ $state }}" @selected($order->estado === $state)>
                    {{ $state }}
                </option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary">Actualizar estado</button>
    </form>
    @endif
    {{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
    @foreach($order->details as $line)
    <article class="data-row"><span>{{ $line->product?->nombre ?: 'Producto no disponible' }} × {{ $line->cantidad }}</span><strong>S/ {{ number_format($line->cantidad * $line->precio_unitario, 2) }}</strong></article>
    @endforeach
    {{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
    @if ((float) $order->descuento > 0)<p class="notice">Cupón {{ $order->cupon_codigo }}: -S/ {{ number_format((float) $order->descuento, 2) }}</p>@endif
    <div class="cart-total"><span>Total</span><strong>S/ {{ number_format((float) $order->total, 2) }}</strong></div>
    @php
        $pagosMercado = $order->payments->filter(fn ($pago) => $pago->medioPago?->codigo === \App\Servicios\Publico\Comercio\ServicioMercadoPago::CODIGO);
        $pagoMercado = $pagosMercado->firstWhere('estado', 'registrado') ?? $pagosMercado->sortByDesc('id')->first();
        $envio = $order->relationLoaded('shipment') ? $order->shipment : null;
        $delivery = $envio?->direccionOperativa($order) ?? $order->direccion_entrega_snapshot ?? [];
    @endphp
    <p class="notice">Entrega: <strong>{{ $delivery['direccion'] ?? 'Por coordinar' }}</strong>@if (! empty($delivery['referencia'])) · {{ $delivery['referencia'] }}@endif</p>
    <p class="notice">Pago: <strong>{{ $order->payments->first()?->medioPago?->nombre ?: 'Pendiente de coordinación' }}</strong></p>
    <p class="notice">Número para rastrear el pedido: <strong>{{ $order->numeroPublico() }}</strong></p>
    <p class="notice">Correo de la compra: <strong>{{ $order->user?->correo ?: $order->cliente_invitado_correo ?: 'Sin correo registrado' }}</strong></p>
    <p class="notice">Guía del transportista: <strong>{{ $envio?->numero_seguimiento ?: 'Por asignar' }}</strong></p>
    <a class="btn btn-ghost" href="{{ route('orders.tracking.index') }}">Rastrear pedido</a>
    <a class="btn btn-primary" href="{{ route('orders.pdf', $order) }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar detalle PDF</a>
    @if ($pagoMercado)
        <p class="notice">{{ match ($pagoMercado->estado) {
            'registrado' => 'Mercado Pago confirmó el pago.',
            'rechazado' => 'Mercado Pago cerró el intento sin confirmar el pago.',
            default => 'El pago con Mercado Pago está pendiente de confirmación.',
        } }}</p>
        @if (config('services.mercado_pago.enabled') && (int) auth()->id() === (int) $order->usuario_id)
            <a class="btn btn-ghost" href="{{ route('checkout.mercado-pago.estado', $order) }}">Consultar pago en Mercado Pago</a>
        @endif
    @else
        <p class="notice">El pedido fue registrado; el pago debe coordinarse por los medios autorizados del negocio.</p>
    @endif
</section>
@endsection
