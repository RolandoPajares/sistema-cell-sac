<section class="assistant-chat panel" id="assistantChat" aria-label="Conversación con MD Assistant">
    <div class="assistant-chat-head">
        <div class="assistant-avatar">MD</div>
        <div>
            <strong>MD Assistant</strong>
            <small><span class="assistant-online-dot"></span> Asistente disponible</small>
        </div>
        <form action="{{ $reiniciarEndpoint ?? route('assistant.reset') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-ghost assistant-clear">Nueva conversación</button>
        </form>
    </div>

    <div class="assistant-messages" role="log" aria-live="polite" aria-label="Mensajes de la conversación" tabindex="0">
        <article class="assistant-message assistant-message-bot">
            <div class="assistant-message-avatar">MD</div>
            <div class="assistant-bubble"><b>MD Assistant</b><p>¡Hola! Cuéntame qué celular buscas y cuánto quieres gastar.</p></div>
        </article>
        @foreach ($historial ?? [] as $turno)
            <article class="assistant-message assistant-message-user">
                <div class="assistant-message-avatar" aria-hidden="true">Tú</div>
                <div class="assistant-bubble"><b>Tú</b><p>{{ $turno['consulta'] }}</p></div>
            </article>
            <article class="assistant-message assistant-message-bot">
                <div class="assistant-message-avatar" aria-hidden="true">MD</div>
                <div class="assistant-bubble">
                    <b>MD Assistant</b>
                    <p>{{ $turno['respuesta']['mensaje'] }}</p>
                    @if (!empty($turno['respuesta']['productos']))
                        <ul class="assistant-product-links">
                            @foreach ($turno['respuesta']['productos'] as $producto)
                                <li class="assistant-chat-product">
                                    <div>
                                        <strong>{{ $producto['nombre'] }}</strong>
                                        <span><b>S/ {{ number_format($producto['precio'], 2) }}</b> · {{ $producto['disponible'] ? 'En stock' : 'Sin stock' }}</span>
                                        @if (isset($turno['respuesta']['comparacion']['presupuesto']))
                                            <span>{{ $producto['precio'] <= $turno['respuesta']['comparacion']['presupuesto'] ? 'Dentro del presupuesto' : 'Fuera del presupuesto' }}</span>
                                        @endif
                                    </div>
                                    <a href="{{ $producto['url'] }}" aria-label="Ver {{ $producto['nombre'] }}">Ver producto</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($loop->last && ($turno['respuesta']['hay_mas'] ?? false))
                        <button type="button" class="assistant-more" data-asistente-mas>Mostrar más opciones</button>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @php
        $suggestions ??= [
            ['icon' => 'bi-controller', 'label' => 'Gaming < S/1500', 'prompt' => 'Quiero un celular para gaming menor a S/1500'],
            ['icon' => 'bi-camera', 'label' => 'Buena cámara', 'prompt' => 'Recomiéndame un celular con buena cámara'],
            ['icon' => 'bi-cash-coin', 'label' => 'Económicos', 'prompt' => '¿Qué celulares económicos tienes?'],
            ['icon' => 'bi-mortarboard', 'label' => 'Para estudiar', 'prompt' => 'Necesito un celular para estudiar'],
            ['icon' => 'bi-arrow-left-right', 'label' => 'Comparar dos', 'prompt' => 'Compara estos dos'],
        ];
        if ($consultarPedidos ?? false) {
            $suggestions[] = ['icon' => 'bi-bag-check', 'label' => 'Mis pedidos', 'prompt' => '¿Cuántos pedidos pendientes tengo?'];
        }
        if ($consultarVentas ?? false) {
            $suggestions[] = ['icon' => 'bi-bar-chart', 'label' => 'Ventas del mes', 'prompt' => 'Dame el resumen de ventas del mes'];
        }
    @endphp

    <div class="assistant-quick-actions" aria-label="Preguntas rápidas">
        @foreach($suggestions as $suggestion)
            <form method="POST" action="{{ $assistantEndpoint ?? route('assistant.ask') }}">
                @csrf
                <input type="hidden" name="consulta" value="{{ $suggestion['prompt'] }}">
                <button type="submit"><i class="bi {{ $suggestion['icon'] }}" aria-hidden="true"></i> {{ $suggestion['label'] }}</button>
            </form>
        @endforeach
    </div>

    <form class="assistant-composer" method="POST" action="{{ $assistantEndpoint ?? route('assistant.ask') }}">
        @csrf
        <input class="input" name="consulta" value="{{ old('consulta') }}" autocomplete="off" maxlength="300" placeholder="Escribe otro mensaje..." aria-label="Tu mensaje" required>
        <button class="btn btn-primary" type="submit"><i class="bi bi-send-fill" aria-hidden="true"></i> Enviar</button>
    </form>
    @error('consulta')
        <p class="assistant-disclaimer assistant-error" role="alert">{{ $message }}</p>
    @enderror
</section>
