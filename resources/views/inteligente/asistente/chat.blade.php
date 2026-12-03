<section class="assistant-chat panel" id="assistantChat" data-endpoint="{{ $assistantEndpoint ?? route('assistant.ask') }}" data-reset-url="{{ $assistantResetUrl }}" data-product-base="{{ route('catalog.show', ['product' => '__PRODUCT__']) }}">
    <div class="assistant-chat-head">
        <div class="assistant-avatar">MD</div>
        <div>
            <strong>MD Assistant</strong>
            <small><span class="assistant-online-dot"></span> Asistente disponible</small>
        </div>
        <a href="{{ url()->current() }}" class="btn btn-ghost assistant-clear" id="assistantClear">Nueva conversación</a>
    </div>

    <div class="assistant-messages" id="assistantMessages" aria-live="polite">
        <article class="assistant-message assistant-message-bot">
            <div class="assistant-message-avatar">MD</div>
            <div class="assistant-bubble"><b>MD Assistant</b><p>{{ session('assistant_answer', '¡Hola! Puedo ayudarte con información autorizada del catálogo.') }}</p></div>
        </article>
        @foreach($assistantHistory as $mensaje)
            <article class="assistant-message assistant-message-{{ $mensaje['rol'] === 'user' ? 'user' : 'bot' }}">
                <div class="assistant-message-avatar">{{ $mensaje['rol'] === 'user' ? 'TÚ' : 'MD' }}</div>
                <div class="assistant-bubble">
                    @if($mensaje['rol'] !== 'user')<b>MD Assistant</b>@endif
                    <p>{{ $mensaje['texto'] }}</p>
                    @if($mensaje['rol'] !== 'user' && ! empty($mensaje['productos']))
                        <div class="assistant-chat-products">
                            @foreach(array_slice($mensaje['productos'], 0, 5) as $producto)
                                <a class="assistant-chat-product" href="{{ route('catalog.show', ['product' => (int) $producto['id']]) }}">Ver {{ $producto['nombre'] }}</a>
                            @endforeach
                        </div>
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
        ];
    @endphp

    <div class="assistant-quick-actions" aria-label="Preguntas rápidas">
        @foreach($suggestions as $suggestion)
            <form method="POST" action="{{ $assistantEndpoint ?? route('assistant.ask') }}">
                @csrf
                <input type="hidden" name="consulta" value="{{ $suggestion['prompt'] }}">
                <button type="submit"><i class="bi {{ $suggestion['icon'] }}"></i> {{ $suggestion['label'] }}</button>
            </form>
        @endforeach
    </div>

    <form class="assistant-composer" id="assistantForm" method="POST" action="{{ $assistantEndpoint ?? route('assistant.ask') }}">
        @csrf
        <input class="input" id="assistantInput" name="consulta" autocomplete="off" maxlength="300" placeholder="Escribe otro mensaje..." required>
        <button class="btn btn-primary" id="assistantSend" type="submit"><i class="bi bi-send-fill"></i> Enviar</button>
    </form>
    <small class="assistant-disclaimer">La respuesta se procesa en Laravel y respeta los permisos vigentes.</small>
</section>
