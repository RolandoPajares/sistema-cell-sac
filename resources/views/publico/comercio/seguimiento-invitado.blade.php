@extends('layouts.tienda.principal')

@section('title', 'Seguimiento del pedido '.$order->numeroPublico())
@section('body_class', 'pagina-seguimiento')

@section('content')
<section class="seguimiento-page container">
    <p class="seguimiento-breadcrumb">Inicio / Detalle del pedido</p>
    <header class="seguimiento-heading">
        <h1>Detalle de tu pedido</h1>
        <p>Consulta los productos, el pago y el estado de la entrega.</p>
    </header>

    @include('publico.comercio.detalle-seguimiento', ['detallePrivado' => true])

    <div class="seguimiento-acciones">
        <a class="btn btn-primary" href="{{ route('orders.pdf', [$order, 'token' => $token]) }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar detalle PDF</a>
        <button type="button" class="btn btn-ghost" data-copy-link>Copiar enlace privado</button>
        @if ($intentoMercadoPago)
            <a class="btn btn-ghost" href="{{ route('checkout.mercado-pago.estado', $order) }}">Consultar pago en Mercado Pago</a>
        @endif
    </div>
</section>
@endsection
