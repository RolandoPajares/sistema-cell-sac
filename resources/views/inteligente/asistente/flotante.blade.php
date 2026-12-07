@php
    // en el panel se usa la ruta privada del asistente, en la tienda la publica
    $assistantPage ??= route('assistant');
    $assistantEndpoint ??= $assistantPage === route('assistant.private') ? route('assistant.private.ask') : route('assistant.ask');
@endphp
<aside class="assistant-float assistant-float--izquierda" aria-label="Asistente IA" data-mini-chat data-endpoint="{{ $assistantEndpoint }}" data-product-base="{{ route('catalog.show', ['product' => '__PRODUCT__']) }}">
    {{-- mini chat: queda oculto hasta que se toca el boton --}}
    <section class="assistant-float-panel" data-mini-chat-panel hidden aria-label="Chat con MD Assistant">
        <header class="assistant-float-header">
            <div class="assistant-float-title">
                <span class="assistant-float-avatar"><img class="assistant-float-icon-image" src="{{ asset('assets/icono.webp') }}" alt="" aria-hidden="true"></span>
                <div>
                    <strong>MD Assistant</strong>
                    <small><i class="bi bi-circle-fill" aria-hidden="true"></i> En línea</small>
                </div>
            </div>
            <div class="assistant-float-actions">
                <button type="button" data-mini-chat-limpiar title="Nueva conversación" aria-label="Nueva conversación"><i class="bi bi-arrow-counterclockwise"></i></button>
                <a href="{{ $assistantPage }}" class="assistant-float-abrir" title="Abrir en pantalla completa" aria-label="Abrir en pantalla completa"><i class="bi bi-arrows-angle-expand"></i></a>
                <button type="button" data-mini-chat-cerrar title="Cerrar" aria-label="Cerrar chat"><i class="bi bi-x-lg"></i></button>
            </div>
        </header>

        <div class="assistant-float-messages" data-mini-chat-mensajes aria-live="polite">
            <article><span><img class="assistant-float-icon-image" src="{{ asset('assets/icono.webp') }}" alt="" aria-hidden="true"></span><p>¡Hola! Pregúntame por celulares, precios o tus pedidos.</p></article>
        </div>

        <div class="assistant-float-prompts" data-mini-chat-sugerencias>
            <button type="button" data-pregunta="¿Qué celulares económicos tienes?"><i class="bi bi-cash-coin"></i> Celulares económicos</button>
            <button type="button" data-pregunta="Recomiéndame un celular con buena cámara"><i class="bi bi-camera"></i> Buena cámara</button>
        </div>

        <form class="assistant-float-form" data-mini-chat-form method="POST" action="{{ $assistantEndpoint }}">
            @csrf
            <input name="consulta" data-mini-chat-entrada autocomplete="off" maxlength="300" placeholder="Escribe tu pregunta..." required>
            <button type="submit" data-mini-chat-enviar><i class="bi bi-send-fill"></i> Enviar</button>
        </form>
    </section>

    {{-- boton que abre y cierra el mini chat (si no carga el JS, sigue siendo un enlace a la pagina del asistente) --}}
    <a class="assistant-float-launcher" data-mini-chat-boton href="{{ $assistantPage }}" aria-expanded="false">
        <span class="assistant-float-launcher-icon"><img class="assistant-float-icon-image" src="{{ asset('assets/icono.webp') }}" alt="" aria-hidden="true"></span>
        <span class="assistant-float-launcher-label"><strong>Asistente IA</strong><small>Ayuda contextual de Technology Cell</small></span>
    </a>
</aside>
