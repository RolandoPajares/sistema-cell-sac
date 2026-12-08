@extends('layouts.tienda.principal')

@section('body_class', 'modulo-checkout')
@section('title', 'Finalizar pedido')

@section('content')
<section>
    <div class="container">
        <div class="auth-wrap panel">
            @if (session('status'))
                <a class="btn btn-ghost" href="{{ route('orders.index') }}">Ver mis pedidos</a>
            @endif

            @if ($lines->isEmpty())
                <p>No hay productos pendientes.</p>
                <a class="btn btn-primary" href="{{ route('catalog.index') }}">Volver al catálogo</a>
            @else
                <div class="checkout-layout">
                    <div class="checkout-main-column">
                        <a class="checkout-back-to-cart" href="{{ route('cart.index') }}">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al carrito
                        </a>
                        <h1>Finalizar pedido</h1>

                        <ol class="checkout-progress" aria-label="Progreso de compra" data-checkout-progress>
                            <li class="is-active"><span>1</span> Identificación</li>
                            <li><span>2</span> Entrega</li>
                            <li><span>3</span> Pago</li>
                            <li><span>4</span> Confirmación</li>
                        </ol>

                        <p>Completa tu identificación, registra la dirección de entrega y selecciona cómo deseas pagar.</p>

                        @unless ($puedeConfirmar)
                            <p>La disponibilidad cambió. Revisa las cantidades en tu carrito antes de confirmar.</p>
                        @endunless

                        @error('checkout_token')
                            <p class="small text-danger" role="alert">{{ $message }}</p>
                        @enderror
                        @if ($errors->has('codigo') || $errorCupon !== null)
                            <p class="small text-danger" role="alert">{{ $errors->first('codigo') ?: $errorCupon }}
                                <a href="{{ route('cart.index') }}">Revisar el cupón en el carrito</a>
                            </p>
                        @endif

                        @php
                            $valorAnterior = static function (string $campo, string $predeterminado = ''): string {
                                $valor = old($campo, $predeterminado);

                                return is_string($valor) ? $valor : '';
                            };
                            $pasoInicial = match (true) {
                                $errors->hasAny(['nombre', 'correo']) => 0,
                                $errors->hasAny(['direccion', 'departamento', 'provincia', 'distrito', 'referencia', 'telefono']) => 1,
                                $errors->has('medio_pago_id') => 2,
                                default => 0,
                            };
                        @endphp
                        <form method="post" action="{{ route('checkout') }}" data-checkout-form data-checkout-wizard data-checkout-initial-step="{{ $pasoInicial }}">
                            @csrf
                            <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">

                            @guest
                                <fieldset class="checkout-step checkout-identification-fields" data-checkout-step="identification">
                                    <legend>1. Identificación</legend>
                                    <label class="checkout-field">Nombres y apellidos
                                        <input name="nombre" value="{{ $valorAnterior('nombre') }}" required maxlength="160" pattern="{{ \App\Rules\NombreCompleto::PATRON }}" placeholder="Ej. María Pérez" autocomplete="name" aria-describedby="checkout-error-nombre" data-checkout-format-error="{{ \App\Rules\NombreCompleto::MENSAJE }}" data-checkout-required-error="{{ \App\Rules\NombreCompleto::MENSAJE }}" @error('nombre') aria-invalid="true" @enderror>
                                        <small class="text-danger" id="checkout-error-nombre" role="alert" @if (!$errors->has('nombre')) hidden @endif>{{ $errors->first('nombre') }}</small>
                                    </label>
                                    <label class="checkout-field">Correo electrónico
                                        <input type="email" name="correo" value="{{ $valorAnterior('correo') }}" required maxlength="160" pattern="[^.\s@]+(?:\.[^.\s@]+)*@[^.\s@]+(?:\.[^.\s@]+)+" inputmode="email" placeholder="correo@ejemplo.com" autocomplete="email" aria-describedby="checkout-error-correo" data-checkout-format-error="Escribe un correo electrónico válido, como nombre@ejemplo.com." @error('correo') aria-invalid="true" @enderror>
                                        <small class="text-danger" id="checkout-error-correo" role="alert" @if (!$errors->has('correo')) hidden @endif>{{ $errors->first('correo') }}</small>
                                    </label>
                                </fieldset>
                            @else
                                <fieldset class="checkout-step checkout-identification-fields" data-checkout-step="identification">
                                    <legend>1. Identificación</legend>
                                    <div class="checkout-identity-summary">
                                        <strong>{{ auth()->user()->nombre }}</strong>
                                        <span>{{ auth()->user()->correo }}</span>
                                        <small>Compra asociada a tu cuenta activa.</small>
                                    </div>
                                </fieldset>
                            @endguest

                            <div class="checkout-step-actions" data-checkout-actions="identification">
                                <button class="btn btn-primary" type="button" data-checkout-next>Siguiente: Entrega <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                            </div>

                            <fieldset class="checkout-step checkout-delivery-fields" data-checkout-step="delivery" hidden>
                                <legend>2. Entrega</legend>
                                @auth
                                    <p class="checkout-field--wide checkout-address-note">
                                        {{ filled($direccionGuardada['direccion'] ?? null) ? 'Usamos tu dirección guardada. Puedes ajustar los datos para este pedido.' : 'Completa el destino para este pedido.' }}
                                        <a href="{{ route('account.profile.show', ['seccion' => 'direccion']) }}">{{ filled($direccionGuardada['direccion'] ?? null) ? 'Editar dirección guardada' : 'Guardar una dirección en mi perfil' }}</a>
                                    </p>
                                @endauth
                                <label class="checkout-field checkout-field--wide">Dirección de entrega
                                    <input name="direccion" value="{{ $valorAnterior('direccion', $direccionGuardada['direccion'] ?? '') }}" required maxlength="255" pattern="{{ \App\Rules\DireccionEntrega::PATRON }}" placeholder="Calle y número, manzana y lote, o sector y vivienda" autocomplete="street-address" aria-describedby="checkout-error-direccion" data-checkout-format-error="{{ \App\Rules\DireccionEntrega::MENSAJE }}" @error('direccion') aria-invalid="true" @enderror>
                                    <small class="text-danger" id="checkout-error-direccion" role="alert" @if (!$errors->has('direccion')) hidden @endif>{{ $errors->first('direccion') }}</small>
                                </label>
                                @foreach (['departamento' => ['Departamento', 'address-level1'], 'provincia' => ['Provincia', 'address-level2'], 'distrito' => ['Distrito o localidad', 'address-level3']] as $campo => [$etiqueta, $autocompletar])
                                    <label class="checkout-field">{{ $etiqueta }}
                                        <input name="{{ $campo }}" value="{{ $valorAnterior($campo, $direccionGuardada[$campo] ?? '') }}" required maxlength="100" pattern="{{ \App\Rules\UbicacionEntrega::PATRON }}" autocomplete="{{ $autocompletar }}" aria-describedby="checkout-error-{{ $campo }}" data-checkout-format-error="{{ \App\Rules\UbicacionEntrega::MENSAJE }}" @error($campo) aria-invalid="true" @enderror>
                                        <small class="text-danger" id="checkout-error-{{ $campo }}" role="alert" @if (!$errors->has($campo)) hidden @endif>{{ $errors->first($campo) }}</small>
                                    </label>
                                @endforeach
                                <label class="checkout-field">Celular para la entrega
                                    <input type="tel" name="telefono" value="{{ $valorAnterior('telefono', $direccionGuardada['telefono'] ?? '') }}" required maxlength="21" pattern="{{ \App\Rules\CelularPeruano::PATRON }}" inputmode="tel" autocomplete="tel" placeholder="9XX XXX XXX" aria-describedby="checkout-error-telefono" data-checkout-format-error="{{ \App\Rules\CelularPeruano::MENSAJE }}" @error('telefono') aria-invalid="true" @enderror>
                                    <small class="text-danger" id="checkout-error-telefono" role="alert" @if (!$errors->has('telefono')) hidden @endif>{{ $errors->first('telefono') }}</small>
                                </label>
                                <label class="checkout-field checkout-field--wide">Referencia <small>(opcional)</small><textarea name="referencia" maxlength="500" placeholder="Número, piso, urbanización u otra indicación" @error('referencia') aria-invalid="true" aria-describedby="checkout-error-referencia" @enderror>{{ $valorAnterior('referencia', $direccionGuardada['referencia'] ?? '') }}</textarea>
                                    @error('referencia')<small class="text-danger" id="checkout-error-referencia" role="alert">{{ $message }}</small>@enderror
                                </label>
                            </fieldset>

                            <div class="checkout-step-actions" data-checkout-actions="delivery" hidden>
                                <button class="btn btn-ghost" type="button" data-checkout-previous><i class="bi bi-arrow-left" aria-hidden="true"></i> Anterior</button>
                                <button class="btn btn-primary" type="button" data-checkout-next>Siguiente: Pago <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                            </div>

                            <fieldset class="checkout-step checkout-payment-fields" data-checkout-step="payment" hidden>
                                <legend>3. Pago</legend>
                                <p class="checkout-payment-help">Selecciona el medio con el que deseas pagar este pedido.</p>
                                @if ($paymentMethods->isNotEmpty())
                                    @php
                                        $mercadoPago = $paymentMethods->firstWhere('codigo', \App\Servicios\Publico\Comercio\ServicioMercadoPago::CODIGO);
                                        $requiereMedio = $paymentMethods->contains(fn ($medio) => $medio->codigo !== \App\Servicios\Publico\Comercio\ServicioMercadoPago::CODIGO);
                                        $medioSeleccionado = old('medio_pago_id', $mercadoPago?->id);
                                    @endphp
                                    <label class="checkout-payment-label" for="medio_pago_id">Medio de pago</label>
                                    <select id="medio_pago_id" name="medio_pago_id" @required($requiereMedio) @error('medio_pago_id') aria-invalid="true" aria-describedby="checkout-error-pago" @enderror data-checkout-payment>
                                        <option value="">{{ $requiereMedio ? 'Selecciona un medio de pago' : 'Coordinar pago con la tienda' }}</option>
                                        @foreach ($paymentMethods as $paymentMethod)
                                            <option value="{{ $paymentMethod->id }}" @selected($medioSeleccionado == $paymentMethod->id)>{{ $paymentMethod->id === $mercadoPago?->id ? 'Mercado Pago' : $paymentMethod->nombre }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($total <= 0)
                                    <p class="checkout-payment-empty">El total es S/ 0.00. Puedes confirmar el pedido y coordinar la entrega con la tienda.</p>
                                @else
                                    <p class="checkout-payment-empty">No hay medios de pago activos configurados. El pedido quedará pendiente de coordinación.</p>
                                @endif
                                @error('medio_pago_id')
                                    <small class="text-danger" id="checkout-error-pago" role="alert">{{ $message }}</small>
                                @enderror
                            </fieldset>

                            <div class="checkout-step-actions" data-checkout-actions="payment" hidden>
                                <button class="btn btn-ghost" type="button" data-checkout-previous><i class="bi bi-arrow-left" aria-hidden="true"></i> Anterior</button>
                                <button class="btn btn-primary" type="button" data-checkout-next>Revisar pedido <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                            </div>

                            <fieldset class="checkout-step checkout-confirmation-fields" data-checkout-step="confirmation" hidden>
                                <legend>4. Confirmación</legend>
                                <div class="checkout-confirmation-summary" data-checkout-summary></div>
                            </fieldset>

                            <div class="checkout-step-actions checkout-final-actions" data-checkout-actions="confirmation" hidden>
                                <button class="btn btn-ghost" type="button" data-checkout-previous><i class="bi bi-arrow-left" aria-hidden="true"></i> Anterior</button>
                                <button class="btn btn-primary checkout-submit" type="submit" data-checkout-confirm @disabled(! $puedeConfirmar || $errorCupon !== null)>Confirmar y registrar pedido</button>
                            </div>
                        </form>
                    </div>

                    <aside class="checkout-order-sidebar" aria-labelledby="checkout-summary-title">
                        <h2 id="checkout-summary-title"><i class="bi bi-receipt" aria-hidden="true"></i> Resumen de la compra</h2>
                        <div class="checkout-order-summary">
                            @foreach ($lines as $line)
                                <article class="checkout-order-item">
                                    <div class="checkout-order-item-image">
                                        @if ($line['product']->url_imagen_principal)
                                            <img src="{{ $line['product']->url_imagen_principal }}" alt="{{ $line['product']->marca }} {{ $line['product']->nombre }}" loading="lazy">
                                        @else
                                            <i class="bi bi-box-seam" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                    <div class="checkout-order-item-info">
                                        <strong>{{ $line['product']->nombre }}</strong>
                                        <small>{{ $line['product']->marca }} · {{ $line['product']->category?->nombre ?: $line['product']->categoria }}</small>
                                        <span>Cantidad: {{ $line['quantity'] }}</span>
                                    </div>
                                    <strong class="checkout-order-item-price">S/ {{ number_format($line['subtotal'], 2) }}</strong>
                                </article>
                            @endforeach
                        </div>

                        <div class="checkout-totals" aria-label="Totales de la compra">
                            <div class="checkout-total-row">
                                <span>Subtotal</span>
                                <strong>S/ {{ number_format($subtotal, 2) }}</strong>
                            </div>
                            <div class="checkout-total-row checkout-total-row--discount">
                                <span>Descuentos</span>
                                <strong>- S/ {{ number_format($descuento, 2) }}</strong>
                            </div>
                            <div class="checkout-total-row checkout-total-row--total">
                                <span>Total</span>
                                <strong data-checkout-total>S/ {{ number_format($total, 2) }}</strong>
                            </div>
                        </div>
                    </aside>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
