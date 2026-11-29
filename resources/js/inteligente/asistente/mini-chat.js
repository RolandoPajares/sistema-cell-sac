/**
 * Archivo: resources/js/inteligente/asistente/mini-chat.js
 * Mini chat flotante del asistente IA (abajo a la derecha).
 * Al tocar el boton se abre una ventanita y las preguntas se envian con fetch, sin salir de la pagina.
 * Usa el mismo historial que la pagina del asistente, asi la conversacion continua en los dos lados.
 */
import { post } from '../../nucleo/http.js';

const miniChat = document.querySelector('[data-mini-chat]');

if (miniChat) {
    const panel = miniChat.querySelector('[data-mini-chat-panel]');
    const boton = miniChat.querySelector('[data-mini-chat-boton]');
    const mensajes = miniChat.querySelector('[data-mini-chat-mensajes]');
    const formulario = miniChat.querySelector('[data-mini-chat-form]');
    const entrada = miniChat.querySelector('[data-mini-chat-entrada]');
    const botonEnviar = miniChat.querySelector('[data-mini-chat-enviar]');
    const sugerencias = miniChat.querySelector('[data-mini-chat-sugerencias]');
    const urlAsistente = miniChat.dataset.endpoint;
    const claveHistorial = 'md-assistant-historial-v2';
    const saludo = mensajes.innerHTML;
    let ocupado = false;

    // escapa el texto para que nunca se ejecute como HTML (evita XSS)
    const escaparHtml = (valor) =>
        String(valor ?? '').replace(/[&<>'"]/g, (caracter) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;',
        })[caracter]);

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

    // lista de productos con enlace a su detalle
    const htmlProductos = (productos) => {
        if (!Array.isArray(productos) || productos.length === 0) {
            return '';
        }

        const base = miniChat.dataset.productBase || '';
        const enlaces = productos.slice(0, 4).map((producto) => {
            const url = base.replace('__PRODUCT__', Number(producto.id) || 0);
            const precio = Number(producto.precio || 0).toFixed(2);
            return `<a href="${escaparHtml(url)}"><strong>${escaparHtml(`${producto.marca || ''} ${producto.nombre || ''}`)}</strong><span>S/ ${precio}</span></a>`;
        });

        return `<div class="assistant-float-productos">${enlaces.join('')}</div>`;
    };

    // agrega una burbuja: rol "user" o "bot"
    const agregarMensaje = (rol, texto, productos = [], esError = false) => {
        const articulo = document.createElement('article');
        articulo.className = rol === 'user' ? 'es-usuario' : '';
        const icono = rol === 'user' ? '<i class="bi bi-person-fill"></i>' : '<i class="bi bi-stars"></i>';
        articulo.innerHTML = `<span>${icono}</span><div><p class="${esError ? 'es-error' : ''}">${escaparHtml(texto)}</p>${htmlProductos(productos)}</div>`;
        mensajes.appendChild(articulo);
        mensajes.scrollTop = mensajes.scrollHeight;
        return articulo;
    };

    const bloquear = (estado) => {
        ocupado = estado;
        entrada.disabled = estado;
        botonEnviar.disabled = estado;
    };

    const abrir = () => {
        panel.hidden = false;
        boton.setAttribute('aria-expanded', 'true');
        miniChat.classList.add('esta-abierto');
        mensajes.scrollTop = mensajes.scrollHeight;
        entrada.focus();
    };

    const cerrar = () => {
        panel.hidden = true;
        boton.setAttribute('aria-expanded', 'false');
        miniChat.classList.remove('esta-abierto');
    };

    // pinta la conversacion guardada
    const cargarHistorial = () => {
        mensajes.innerHTML = saludo;
        leerHistorial().forEach((mensaje) => agregarMensaje(mensaje.rol, mensaje.texto, mensaje.productos || []));
    };

    const preguntar = async (pregunta) => {
        const texto = String(pregunta || '').trim();
        if (!texto || ocupado) {
            return;
        }

        const historial = leerHistorial().slice(-6).map((mensaje) => ({ rol: mensaje.rol, texto: String(mensaje.texto).slice(0, 600) }));

        agregarMensaje('user', texto);
        guardarEnHistorial('user', texto);
        entrada.value = '';
        sugerencias.hidden = true;
        bloquear(true);
        const escribiendo = agregarMensaje('bot', 'Escribiendo...');
        escribiendo.classList.add('esta-escribiendo');

        try {
            const datos = await post(urlAsistente, { consulta: texto, historial });
            const respuesta = datos?.respuesta || {};
            const mensaje = respuesta.mensaje || 'Aquí estoy para ayudarte.';
            escribiendo.remove();
            agregarMensaje('bot', mensaje, respuesta.productos || []);
            guardarEnHistorial('bot', mensaje, respuesta.productos || []);
        } catch (error) {
            escribiendo.remove();
            const muchas = String(error.message).includes('429') || /too many/i.test(error.message);
            agregarMensaje('bot', muchas ? 'Hiciste muchas consultas seguidas. Espera un minuto.' : 'No pude responder en este momento. Inténtalo otra vez.', [], true);
        } finally {
            bloquear(false);
            entrada.focus();
        }
    };

    // el boton abre o cierra (sin JS seria un enlace normal a la pagina del asistente)
    boton.addEventListener('click', (evento) => {
        evento.preventDefault();
        if (panel.hidden) {
            cargarHistorial();
            abrir();
        } else {
            cerrar();
        }
    });

    miniChat.querySelector('[data-mini-chat-cerrar]')?.addEventListener('click', cerrar);

    miniChat.querySelector('[data-mini-chat-limpiar]')?.addEventListener('click', () => {
        sessionStorage.removeItem(claveHistorial);
        mensajes.innerHTML = saludo;
        sugerencias.hidden = false;
        entrada.focus();
    });

    sugerencias.addEventListener('click', (evento) => {
        const sugerencia = evento.target.closest('[data-pregunta]');
        if (sugerencia) {
            preguntar(sugerencia.dataset.pregunta);
        }
    });

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        preguntar(entrada.value);
    });

    // con la tecla Escape se cierra
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !panel.hidden) {
            cerrar();
        }
    });
}
