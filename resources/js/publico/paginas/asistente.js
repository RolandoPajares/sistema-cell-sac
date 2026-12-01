import { post } from '../../nucleo/http.js';

const chat = document.querySelector('#assistantChat');
if (chat) {
    const mensajes = chat.querySelector('.assistant-messages');
    const formulario = chat.querySelector('.assistant-composer');
    const campo = formulario.elements.namedItem('consulta');
    const moneda = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
    let enviando = false;

    function mostrarUltimoMensaje() {
        mensajes.scrollTop = mensajes.scrollHeight;
    }

    function agregarMensaje(texto, esUsuario = false) {
        const mensaje = document.createElement('article');
        const avatar = document.createElement('div');
        const burbuja = document.createElement('div');
        const etiqueta = document.createElement('b');
        const contenido = document.createElement('p');

        mensaje.className = `assistant-message assistant-message-${esUsuario ? 'user' : 'bot'}`;
        avatar.className = 'assistant-message-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.textContent = esUsuario ? 'Tú' : 'MD';
        burbuja.className = 'assistant-bubble';
        etiqueta.textContent = esUsuario ? 'Tú' : 'MD Assistant';
        contenido.textContent = texto;

        burbuja.append(etiqueta, contenido);
        mensaje.append(avatar, burbuja);
        mensajes.append(mensaje);
        mostrarUltimoMensaje();
        return { mensaje, burbuja, contenido };
    }

    function mostrarProductos(burbuja, productos, comparacion) {
        if (!productos.length) return;

        const lista = document.createElement('ul');
        lista.className = 'assistant-product-links';
        for (const producto of productos) {
            if (typeof producto.url !== 'string') continue;

            const url = new URL(producto.url, window.location.href);
            if (url.origin !== window.location.origin) continue;

            const tarjeta = document.createElement('li');
            const detalles = document.createElement('div');
            const nombre = document.createElement('strong');
            const precio = document.createElement('span');
            const enlace = document.createElement('a');

            tarjeta.className = 'assistant-chat-product';
            nombre.textContent = producto.nombre;
            precio.textContent = `${moneda.format(producto.precio)} · ${producto.disponible ? 'En stock' : 'Sin stock'}`;
            enlace.href = url.href;
            enlace.textContent = 'Ver producto';
            enlace.setAttribute('aria-label', `Ver ${producto.nombre}`);
            detalles.append(nombre, precio);
            if (typeof comparacion?.presupuesto === 'number') {
                const presupuesto = document.createElement('span');
                presupuesto.textContent = producto.precio <= comparacion.presupuesto
                    ? 'Dentro del presupuesto'
                    : 'Fuera del presupuesto';
                detalles.append(presupuesto);
            }
            tarjeta.append(detalles, enlace);
            lista.append(tarjeta);
        }
        if (lista.childElementCount) burbuja.append(lista);
    }

    async function enviar(consulta, desdeCampo = false) {
        if (!consulta || enviando) return;

        enviando = true;
        const botones = chat.querySelectorAll('button');
        botones.forEach((boton) => { boton.disabled = true; });
        const anterior = chat.querySelector('[data-asistente-mas]');
        const entrada = agregarMensaje(consulta, true);
        const salida = agregarMensaje('Buscando en el catálogo…');
        if (desdeCampo) campo.value = '';

        try {
            const { respuesta } = await post(formulario.action, { consulta }, { signal: AbortSignal.timeout(40000) });
            salida.contenido.textContent = respuesta.mensaje;
            mostrarProductos(salida.burbuja, respuesta.productos ?? [], respuesta.comparacion);
            anterior?.remove();
            if (respuesta.hay_mas) {
                const mas = document.createElement('button');
                mas.type = 'button';
                mas.dataset.asistenteMas = '1';
                mas.className = 'assistant-more';
                mas.textContent = 'Mostrar más opciones';
                salida.burbuja.append(mas);
            }
        } catch (error) {
            entrada.mensaje.remove();
            salida.contenido.classList.add('assistant-error');
            if (error.status === 429) {
                const espera = Math.max(1, Math.ceil(error.retryAfter || 1));
                salida.contenido.textContent = `Alcanzaste el límite de consultas. Vuelve a intentar en ${espera} s.`;
            } else {
                salida.contenido.textContent = error.status === 419
                    ? 'La sesión caducó. Actualiza la página y vuelve a intentar.'
                    : 'La consulta no pudo completarse. Puedes enviarla de nuevo.';
            }
            if (desdeCampo && campo.value === '') campo.value = consulta;
        } finally {
            enviando = false;
            botones.forEach((boton) => { boton.disabled = false; });
            mostrarUltimoMensaje();
        }
    }

    chat.addEventListener('submit', (evento) => {
        const control = evento.target.elements.namedItem('consulta');
        if (!control) return;

        evento.preventDefault();
        void enviar(control.value.trim(), control === campo);
    });

    chat.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-asistente-mas]')) {
            void enviar('Muéstrame más opciones');
        }
    });

    requestAnimationFrame(mostrarUltimoMensaje);
}
