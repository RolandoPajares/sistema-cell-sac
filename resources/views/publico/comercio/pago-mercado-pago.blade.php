@extends('layouts.tienda.principal')

@section('body_class', 'modulo-checkout')
@section('title', 'Pago con Mercado Pago')

@section('content')
    <section>
        <div class="container">
            <div class="auth-wrap">
                <div class="checkout-main-column">
                    <h1>Pago del pedido #{{ $pedido->id }}</h1>
                    <p>Importe del pedido <strong>S/ {{ number_format((float) $pedido->total, 2) }}</strong></p>

                    @if ($estado === 'aprobado')
                        <p role="status">Mercado Pago confirmó el pago.</p>
                    @elseif ($estado === 'rechazado')
                        <p role="status">Mercado Pago cerró el intento sin confirmar el pago.</p>
                    @elseif ($pedido->estado === 'Cancelado')
                        <p role="status">El pedido está cancelado.</p>
                    @elseif ($urlPago)
                        <p role="status">El pedido está registrado y el pago sigue pendiente. Continúa en Mercado Pago para ingresar los datos de la tarjeta de prueba.</p>
                    @else
                        <p role="status">El pago está pendiente de confirmación.</p>
                    @endif

                    <div class="checkout-step-actions">
                        @if ($urlPago)
                            <a class="btn btn-primary" href="{{ $urlPago }}" referrerpolicy="no-referrer">Continuar en Mercado Pago</a>
                        @elseif ($puedeContinuar)
                            <form method="POST" action="{{ route('checkout.mercado-pago.continuar', $pedido) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary">Continuar en Mercado Pago</button>
                            </form>
                        @endif
                        @if ($renovarIntento)
                            <form method="POST" action="{{ route('checkout.mercado-pago.continuar', $pedido) }}">
                                @csrf
                                <input type="hidden" name="renovar_intento" value="{{ $renovarIntento }}">
                                <button type="submit" class="btn btn-ghost">Generar otro enlace de pago</button>
                            </form>
                        @endif
                        @if (in_array($estado, ['iniciado', 'pendiente'], true) && $pedido->estado !== 'Cancelado')
                            <a class="btn btn-ghost" href="{{ route('checkout.mercado-pago.estado', $pedido) }}">Consultar estado del pago</a>
                        @endif
                        <a class="btn btn-ghost" href="{{ $enlacePedido }}">Ver mi pedido</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
