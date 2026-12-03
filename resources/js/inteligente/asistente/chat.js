/**
 * Archivo: resources/js/inteligente/asistente/chat.js
 * Chat de MD Assistant sin recargar la pagina.
 * Envia la consulta con fetch (async/await), muestra "escribiendo..." mientras espera
 * y guarda la conversacion en sessionStorage para no perderla al cambiar de pagina.
 * Si este archivo no carga, los formularios del chat siguen funcionando con POST normal.
 */
import { post } from '../../nucleo/http.js';

const chatAsistente = document.getElementById('assistantChat');

if (chatAsistente) {
    const formulario = document.getElementById('assistantForm');
    const entrada = document.getElementById('assistantInput');
    const mensajes = document.getElementById('assistantMessages');
    const botonEnviar = document.getElementById('assistantSend');
    const urlAsistente = chatAsistente.dataset.endpoint;
    const claveHistorial = `md-assistant-historial-v2:${urlAsistente}`;
    let ocupado = false;

    // Convierte los caracteres especiales para que el texto nunca se ejecute como HTML (evita XSS).
    const escaparHtml = (valor) =>
        String(valor ?? '').replace(/[&<>'"]/g, (caracter) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            "'": "&#39;",
            '"': "&quot;",
        })[caracter]);

    // Lee y guarda la conversacion (solo texto y productos, nunca HTML).
    const leerHistorial = () => {
        try {
            const datos = JSON.parse(sessionStorage.getItem(claveHistorial) || '[]');
            return Array.isArray(datos) ? datos : [];
        } catch (error) {
            return [];
        }
    };

    const guardarEnHistorial = (rol, texto, productos = []) => {
        const historial = leerHistorial();
        historial.push({ rol, texto, productos });
        sessionStorage.setItem(claveHistorial, JSON.stringify(historial.slice(-20)));
    };

    const bajarAlFinal = () => {
        mensajes.scrollTop = mensajes.scrollHeight;
    };

    // Arma la lista de productos sugeridos con enlace a su detalle.
    const renderizarProductos = (productos) => {
        if (!Array.isArray(productos) || productos.length === 0) {
            return '';
        }

        const base = chatAsistente.dataset.productBase || '';
        const enlaces = productos.slice(0, 5).map((producto) => {
            const url = base.replace('__PRODUCT__', Number(producto.id) || 0);
            const precio = Number(producto.precio || 0).toFixed(2);

            return `<a class="assistant-chat-product" href="${escaparHtml(url)}"><strong>${escaparHtml((producto.marca || "") + " " + (producto.nombre || ""))}</strong><span>S/ ${precio}</span></a>`;
        });

        return `<div class="assistant-chat-products">${enlaces.join('')}</div>`;
    };

    // Agrega una burbuja al chat. rol = "user" o "bot". contenidoHtml ya debe venir escapado.
    const agregarMensaje = (rol, contenidoHtml) => {
        const articulo = document.createElement('article');
        articulo.className = `assistant-message assistant-message-${rol}`;
        articulo.innerHTML = `<div class="assistant-message-avatar">${rol === 'user' ? 'TÚ' : 'MD'}</div><div class="assistant-bubble">${contenidoHtml}</div>`;
        mensajes.appendChild(articulo);
        bajarAlFinal();

        return articulo;
    };

    const burbujaUsuario = (texto) => `<p>${escaparHtml(texto)}</p>`;
    const burbujaBot = (texto, productos = []) => `<b>MD Assistant</b><p>${escaparHtml(texto)}</p>${renderizarProductos(productos)}`;

    // Burbuja de "escribiendo..." con los tres puntitos animados.
    const mostrarEscribiendo = () => {
        const articulo = document.createElement('article');
        articulo.className = 'assistant-message assistant-message-bot assistant-typing';
        articulo.innerHTML = '<div class="assistant-message-avatar">MD</div><div class="assistant-bubble" aria-label="MD Assistant está escribiendo"><i></i><i></i><i></i></div>';
        mensajes.appendChild(articulo);
        bajarAlFinal();

        return articulo;
    };

    const bloquear = (estado) => {
        ocupado = estado;
        entrada.disabled = estado;
        botonEnviar.disabled = estado;
        chatAsistente.setAttribute('aria-busy', estado ? 'true' : 'false');
        chatAsistente.querySelectorAll('.assistant-quick-actions button').forEach((boton) => {
            boton.disabled = estado;
        });
    };

    // Envia la pregunta al servidor y pinta la respuesta.
    const preguntarAsistente = async (pregunta) => {
        const texto = pregunta.trim();
        if (!texto || ocupado) {
            return;
        }

        // Los ultimos mensajes van como contexto para que la IA siga la conversacion.
        const historial = leerHistorial().slice(-6).map((mensaje) => ({ rol: mensaje.rol, texto: String(mensaje.texto).slice(0, 600) }));

        agregarMensaje('user', burbujaUsuario(texto));
        guardarEnHistorial('user', texto);
        entrada.value = '';
        bloquear(true);
        const escribiendo = mostrarEscribiendo();

        try {
            const datos = await post(urlAsistente, { consulta: texto, historial });
            const respuesta = datos?.respuesta || {};
            const productos = respuesta.productos || [];

            escribiendo.remove();
            agregarMensaje('bot', `<b>MD Assistant</b><p>${escaparHtml(respuesta.mensaje || 'Aquí estoy para ayudarte.')}</p>${renderizarProductos(productos)}`);
            guardarEnHistorial('bot', respuesta.mensaje || 'Aquí estoy para ayudarte.', productos);
        } catch (error) {
            escribiendo.remove();
            const muchasConsultas = String(error.message).includes('429') || /too many/i.test(error.message);
            const aviso = muchasConsultas
                ? 'Hiciste muchas consultas seguidas. Espera un minuto y vuelve a intentarlo.'
                : 'No pude responder en este momento. Inténtalo nuevamente en unos segundos.';
            agregarMensaje('bot', `<b>MD Assistant</b><p class="assistant-error">${escaparHtml(aviso)}</p>`);
        } finally {
            bloquear(false);
            entrada.focus();
        }
    };

    // Un solo evento para el formulario principal y los botones de preguntas rapidas.
    chatAsistente.addEventListener('submit', (evento) => {
        const form = evento.target;
        const consulta = new FormData(form).get('consulta');
        if (typeof consulta !== 'string') {
            return;
        }

        evento.preventDefault();
        preguntarAsistente(consulta);
    });

    // El servidor conserva el historial y los filtros; se reinician juntos.
    document.getElementById('assistantClear')?.addEventListener('click', async (evento) => {
        evento.preventDefault();
        try {
            const respuesta = await fetch(chatAsistente.dataset.resetUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': formulario.querySelector('input[name="_token"]').value },
            });
            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }
            sessionStorage.removeItem(claveHistorial);
            mensajes.replaceChildren();
            agregarMensaje('bot', burbujaBot('Conversación reiniciada. ¿Qué celular, presupuesto o característica quieres consultar?'));
            entrada.focus();
        } catch (error) {
            agregarMensaje('bot', burbujaBot('No pude reiniciar la conversación. Inténtalo nuevamente.'));
        }
    });

    formulario?.setAttribute('novalidate', 'novalidate');
}
