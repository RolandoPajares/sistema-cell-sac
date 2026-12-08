@extends('layouts.tienda.principal')

@section('title', 'Seguimiento de pedido')
@section('body_class', 'pagina-seguimiento')

@section('content')
<section class="seguimiento-page container">
    <p class="seguimiento-breadcrumb">Inicio / Seguimiento de pedido</p>
    <header class="seguimiento-heading">
        <h1>¿Dónde está mi pedido?</h1>
        <p>Consulta el avance con el número de pedido y el correo que usaste en la compra.</p>
    </header>
    <form class="seguimiento-search" method="post" action="{{ route('orders.tracking.search') }}">
        @csrf
        <label>Número de pedido<input name="numero_pedido" value="{{ old('numero_pedido', $order?->numeroPublico()) }}" placeholder="CELL-000125" maxlength="40" required></label>
        <label>Correo electrónico<input type="email" name="correo" value="{{ old('correo', $order?->cliente_invitado_correo ?: $order?->user?->correo) }}" placeholder="cliente@ejemplo.com" maxlength="160" autocomplete="email" required></label>
        <button type="submit">Rastrear pedido</button>
    </form>
    @if ($errors->any())
        <div class="seguimiento-error" role="alert">{{ $errors->first() }}</div>
    @endif
    @if ($order)
        @include('publico.comercio.detalle-seguimiento', ['detallePrivado' => false])
    @endif
</section>
@endsection
